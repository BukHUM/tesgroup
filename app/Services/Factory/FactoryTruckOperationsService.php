<?php

namespace App\Services\Factory;

use App\Support\SchemaCache;

use App\Models\FactoryVisit;
use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Models\User;
use App\Services\TransactionBulkStatusService;
use App\Support\FactoryVisitStatus;
use App\Support\TransactionListStatus;
use App\Support\TransactionRefNo;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * มุมมอง「รถที่กำลังปฏิบัติงาน」 — จากรายการเก็บขน + เช็คอินที่โรงกำจัด (ไม่ต้องเปิดรอบ)
 */
class FactoryTruckOperationsService
{
    /** @var array<string, array<int|string, array{at: string, type: string}>> */
    private array $checkinsByDateCache = [];

    /** @var array<string, array<string, FactoryVisit>> */
    private array $visitsByDateCache = [];

    /** @var array<int, array{driver_name: ?string, worker_names: list<string>}> */
    private array $personnelByTxCache = [];

    private ?bool $checkinTableExists = null;

    private ?string $checkinTimeColumn = null;

    private ?bool $transactionWorkerTableExists = null;

    public function __construct(
        private readonly TransactionBulkStatusService $bulkStatus,
        private readonly FactoryVisitService $visits,
    ) {}

    /**
     * รายการที่เก็บแล้ว (หรือมีน้ำหนักขยะ) และยังไม่เช็คเอาท์จาก รพ.
     */
    public function eligibleForFactoryBulkCheckout(Transaction $tx): bool
    {
        if ((int) $tx->inactive === 1) {
            return false;
        }

        if (TransactionListStatus::hasCompleted($tx)) {
            return false;
        }

        if (TransactionListStatus::hasFactoryCheckedIn($tx)) {
            return false;
        }

        if (TransactionListStatus::hasHospitalCheckedOut($tx)) {
            return true;
        }

        if (TransactionListStatus::hasCheckedIn($tx)) {
            return true;
        }

        $tx->loadMissing('details');

        return (float) $tx->details->where('inactive', 0)->sum('waste_weight') > 0;
    }

    /**
     * เช็คอินที่ศูนย์กำจัด — บันทึกเช็คเอาท์จาก รพ. ทุกรายการที่เก็บแล้วในครั้งเดียว
     *
     * @param  list<int>|null  $routeIds
     * @return array{ok: bool, message: string, processed: int, skipped: list<array<string, mixed>>}
     */
    public function bulkCheckInAtFactory(
        int $carId,
        int $factoryId,
        string $date,
        ?array $routeIds,
        int $userId,
    ): array {
        $txs = $this->transactionsForTruck($carId, $factoryId, $date, $routeIds);
        $ids = $txs
            ->filter(fn (Transaction $tx) => $this->eligibleForFactoryBulkCheckout($tx))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if ($ids === []) {
            return [
                'ok' => false,
                'message' => 'ไม่มีรายการที่พร้อมเช็คอินที่ศูนย์กำจัด (ต้องเก็บขยะแล้วและยังไม่เช็คเอาท์)',
                'processed' => 0,
                'skipped' => [],
            ];
        }

        $result = $this->bulkStatus->applyFactoryCheckInAtFactory($ids, $userId);

        if ($result['processed'] === 0) {
            $firstReason = $result['skipped'][0]['reason'] ?? 'ไม่สามารถบันทึกได้';

            return [
                'ok' => false,
                'message' => $firstReason,
                'processed' => 0,
                'skipped' => $result['skipped'],
            ];
        }

        try {
            $this->visits->ensureVisitForWeighing($carId, $factoryId, $date, $userId);
        } catch (\Throwable $e) {
            // visit อาจมีอยู่แล้ว — ไม่บล็อกการเช็คอินรายการ แต่บันทึก log ไว้ตรวจสอบ
            report($e);
        }

        $message = "บันทึกเช็คอินที่ศูนย์กำจัดแล้ว {$result['processed']} รายการ";
        if ($result['skipped'] !== []) {
            $message .= ' (ข้าม '.count($result['skipped']).' รายการ)';
        }

        return [
            'ok' => true,
            'message' => $message,
            'processed' => $result['processed'],
            'skipped' => $result['skipped'],
        ];
    }

    /**
     * รายการรถสำหรับหน้า factory-visits — โหลด check-in / visit / personnel แบบ batch
     *
     * @param  list<int>|null  $routeIds
     * @return array{trucks: list<array<string, mixed>>, overdueTrucks: list<array<string, mixed>>}
     */
    public function indexTruckLists(string $viewDate, ?array $routeIds = null): array
    {
        $viewDateNorm = Carbon::parse($viewDate)->format('Y-m-d');
        $allRows = $this->queryIndexTransactions($viewDateNorm, $routeIds);

        $activeRows = $allRows->filter(
            fn (Transaction $tx) => Carbon::parse($tx->doc_date)->format('Y-m-d') === $viewDateNorm,
        );
        $overdueRows = $allRows->filter(
            fn (Transaction $tx) => Carbon::parse($tx->doc_date)->format('Y-m-d') !== $viewDateNorm,
        );

        $workDates = $allRows
            ->map(fn (Transaction $tx) => Carbon::parse($tx->doc_date)->format('Y-m-d'))
            ->push($viewDateNorm)
            ->unique(fn (string $date) => $date)
            ->values()
            ->all();

        $this->ensureCheckinsCached($workDates);
        $this->ensureVisitsCached($workDates, $routeIds);

        if ($allRows->isNotEmpty()) {
            $this->personnelByTransaction($allRows->pluck('id')->map(fn ($id) => (int) $id)->all());
        }

        return [
            'trucks' => $this->buildActiveTruckGroupsFromRows($activeRows, $viewDateNorm, $routeIds),
            'overdueTrucks' => $this->buildOverdueTruckGroupsFromRows($overdueRows, $routeIds),
        ];
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return list<array<string, mixed>>
     */
    public function listActiveTrucks(string $date, ?array $routeIds = null): array
    {
        $date = Carbon::parse($date)->format('Y-m-d');
        $rows = $this->queryTransactionsForActiveDate($date, $routeIds);

        if ($rows->isEmpty()) {
            return [];
        }

        $this->ensureCheckinsCached([$date]);
        $this->ensureVisitsCached([$date], $routeIds);

        return $this->buildActiveTruckGroupsFromRows($rows, $date, $routeIds);
    }

    /**
     * @param  Collection<int, Transaction>  $rows
     * @param  list<int>|null  $routeIds
     * @return list<array<string, mixed>>
     */
    private function buildActiveTruckGroupsFromRows(Collection $rows, string $date, ?array $routeIds): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $checkins = $this->factoryCheckinsForDate($date);
        $visitsByCar = $this->visitsByCarForDate($date, $routeIds);
        $personnelByTx = $this->personnelByTransaction($rows->pluck('id')->map(fn ($id) => (int) $id)->all());

        $groups = [];
        foreach ($rows->groupBy(fn (Transaction $tx) => $this->groupKey($tx)) as $key => $txs) {
            /** @var Transaction $first */
            $first = $txs->first();
            $carId = (int) $first->car_id;
            $factoryId = (int) $first->factory_id;

            $stats = $this->summarizeTransactions($txs);
            if ($stats['stops_total'] === 0) {
                continue;
            }

            $visit = $visitsByCar[$carId.'|'.$factoryId] ?? null;
            $checkin = $this->resolveGroupCheckin($txs, $carId, (int) ($first->driver_id ?? 0), $checkins, $visit);

            if (! $this->isActiveTruck($stats, $visit)) {
                continue;
            }

            $phase = $this->resolveTruckPhase($stats, $visit, $checkin);
            $dashboardStatus = $this->resolveDashboardStatus($stats, $visit, $checkin);
            $personnel = $this->aggregatePersonnel($txs, $personnelByTx);

            $groups[] = [
                'group_key' => $key,
                'work_date' => $date,
                'car_id' => $carId,
                'car_no' => $first->car?->car_no ?? '—',
                'factory_id' => $factoryId,
                'factory_name' => $first->factory?->full_name ?? $first->factory?->shot_name ?? '—',
                'route_parent_zone_id' => (int) $first->route_parent_zone_id,
                'route_label' => $first->routeParentZone?->routeListLabel() ?? '—',
                'route_code_label' => $first->routeParentZone?->routeCodeLabel() ?? '—',
                'driver_name' => $personnel['driver_name'],
                'workers_label' => $personnel['workers_label'],
                'worker_names' => $personnel['worker_names'],
                'factory_checkin_at' => $checkin['at'] ?? null,
                'phase' => $phase['key'],
                'phase_label' => $phase['label'],
                'dashboard_status_key' => $dashboardStatus['key'],
                'dashboard_status_label' => $dashboardStatus['label'],
                'stops_total' => $stats['stops_total'],
                'stops_done_factory' => $stats['stops_done_factory'],
                'stops_collected' => $stats['stops_collected'],
                'stops_in_progress' => $stats['stops_in_progress'],
                'stops_pending' => $stats['stops_pending'],
                'stops_remaining' => $stats['stops_total'] - $stats['stops_collected'],
                'sum_waste_weight_kg' => round($stats['sum_waste_kg'], 2),
                'visit_id' => $visit ? (int) $visit->id : null,
                'visit_status' => $visit?->status,
                'visit_status_label' => $visit ? $visit->statusLabel() : null,
                'net_weight_kg' => $visit?->net_weight_kg !== null ? (float) $visit->net_weight_kg : null,
                'weight_delta_kg' => $visit?->weight_delta_kg !== null ? (float) $visit->weight_delta_kg : null,
                'can_weigh' => $this->canStartTruckWeighing($stats, $visit, $checkin),
            ];
        }

        usort($groups, fn ($a, $b) => strcmp($a['car_no'], $b['car_no']));

        return $groups;
    }

    /**
     * รถที่มีรายการเก็บเสร็จแล้วจากวันก่อนหน้า แต่ยังไม่รับมอบที่โรงกำจัดครบ
     *
     * @param  list<int>|null  $routeIds
     * @return list<array<string, mixed>>
     */
    public function listOverdueFactoryPendingTrucks(string $viewDate, ?array $routeIds = null): array
    {
        $viewDateNorm = Carbon::parse($viewDate)->format('Y-m-d');
        $rows = $this->queryOverdueTransactions($viewDateNorm, $routeIds);

        if ($rows->isEmpty()) {
            return [];
        }

        $workDates = $rows
            ->map(fn (Transaction $tx) => Carbon::parse($tx->doc_date)->format('Y-m-d'))
            ->unique(fn (string $date) => $date)
            ->values()
            ->all();
        $this->ensureCheckinsCached($workDates);
        $this->ensureVisitsCached($workDates, $routeIds);

        return $this->buildOverdueTruckGroupsFromRows($rows, $routeIds);
    }

    /**
     * @param  Collection<int, Transaction>  $rows
     * @param  list<int>|null  $routeIds
     * @return list<array<string, mixed>>
     */
    private function buildOverdueTruckGroupsFromRows(Collection $rows, ?array $routeIds): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $personnelByTx = $this->personnelByTransaction($rows->pluck('id')->map(fn ($id) => (int) $id)->all());

        $grouped = $rows->groupBy(fn (Transaction $tx) => $this->groupKey($tx).'|'.Carbon::parse($tx->doc_date)->format('Y-m-d'));
        $groups = [];

        foreach ($grouped as $txs) {
            /** @var Transaction $first */
            $first = $txs->first();
            $workDate = Carbon::parse($first->doc_date)->format('Y-m-d');
            $carId = (int) $first->car_id;
            $factoryId = (int) $first->factory_id;

            $stats = $this->summarizeTransactions($txs);
            $checkins = $this->factoryCheckinsForDate($workDate);
            $visit = $this->visitsByCarForDate($workDate, $routeIds)[$carId.'|'.$factoryId] ?? null;

            if ($stats['stops_total'] === 0 || ! $this->isActiveTruck($stats, $visit)) {
                continue;
            }
            $checkin = $this->resolveGroupCheckin($txs, $carId, (int) ($first->driver_id ?? 0), $checkins, $visit);

            $phase = $this->resolveTruckPhase($stats, $visit, $checkin);
            $dashboardStatus = $this->resolveDashboardStatus($stats, $visit, $checkin);
            $personnel = $this->aggregatePersonnel($txs, $personnelByTx);

            $groups[] = [
                'group_key' => $this->groupKey($first).'|'.$workDate,
                'work_date' => $workDate,
                'is_overdue_carryover' => true,
                'car_id' => $carId,
                'car_no' => $first->car?->car_no ?? '—',
                'factory_id' => $factoryId,
                'factory_name' => $first->factory?->full_name ?? $first->factory?->shot_name ?? '—',
                'route_parent_zone_id' => (int) $first->route_parent_zone_id,
                'route_label' => $first->routeParentZone?->routeListLabel() ?? '—',
                'route_code_label' => $first->routeParentZone?->routeCodeLabel() ?? '—',
                'driver_name' => $personnel['driver_name'],
                'workers_label' => $personnel['workers_label'],
                'worker_names' => $personnel['worker_names'],
                'factory_checkin_at' => $checkin['at'] ?? null,
                'phase' => $phase['key'],
                'phase_label' => $phase['label'],
                'dashboard_status_key' => $dashboardStatus['key'],
                'dashboard_status_label' => $dashboardStatus['label'],
                'stops_total' => $stats['stops_total'],
                'stops_done_factory' => $stats['stops_done_factory'],
                'stops_collected' => $stats['stops_collected'],
                'stops_in_progress' => $stats['stops_in_progress'],
                'stops_pending' => $stats['stops_pending'],
                'stops_remaining' => $stats['stops_total'] - $stats['stops_collected'],
                'sum_waste_weight_kg' => round($stats['sum_waste_kg'], 2),
                'visit_id' => $visit ? (int) $visit->id : null,
                'visit_status' => $visit?->status,
                'visit_status_label' => $visit ? $visit->statusLabel() : null,
                'net_weight_kg' => $visit?->net_weight_kg !== null ? (float) $visit->net_weight_kg : null,
                'weight_delta_kg' => $visit?->weight_delta_kg !== null ? (float) $visit->weight_delta_kg : null,
                'can_weigh' => $this->canStartTruckWeighing($stats, $visit, $checkin),
            ];
        }

        usort($groups, fn ($a, $b) => [$a['work_date'], $a['car_no']] <=> [$b['work_date'], $b['car_no']]);

        return $groups;
    }

    /**
     * @return array<int, string>
     */
    private function truckListEagerLoads(): array
    {
        return [
            'car:id,car_no',
            'factory:id,full_name,shot_name',
            'routeParentZone:id,parent_id,applies_all_regions,parent_zone_name,parent_zone_code',
            'routeParentZone.thailandProvinces:id,name_th',
            // driver names come from loadPersonnelForTransactions (single tb_user batch)
            'details',
        ];
    }

    /**
     * โหลดรายการเก็บขนสำหรับหน้า index ครั้งเดียว (วันนี้ + งานค้าง)
     *
     * @param  list<int>|null  $routeIds
     * @return Collection<int, Transaction>
     */
    private function queryIndexTransactions(string $viewDate, ?array $routeIds): Collection
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->where(function ($q) use ($viewDate) {
                $q->whereDate('doc_date', $viewDate)
                    ->orWhere(function ($q2) use ($viewDate) {
                        $q2->whereNull('completed_at')
                            ->whereDate('doc_date', '<', $viewDate)
                            ->where(function ($q3) {
                                $q3->whereNotNull('hospital_checked_out_at')
                                    ->orWhereNotNull('factory_checked_in_at');
                            });
                    });
            });

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        return $query
            ->with($this->truckListEagerLoads())
            ->orderBy('doc_date')
            ->orderBy('car_id')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, Transaction>
     */
    private function queryTransactionsForActiveDate(string $date, ?array $routeIds): Collection
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $date);

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        return $query
            ->with($this->truckListEagerLoads())
            ->orderBy('car_id')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, Transaction>
     */
    private function queryOverdueTransactions(string $viewDate, ?array $routeIds): Collection
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereNull('completed_at')
            ->whereDate('doc_date', '<', $viewDate)
            ->where(function ($q) {
                $q->whereNotNull('hospital_checked_out_at')
                    ->orWhereNotNull('factory_checked_in_at');
            });

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        return $query
            ->with($this->truckListEagerLoads())
            ->orderBy('doc_date')
            ->orderBy('car_id')
            ->orderBy('id')
            ->get();
    }

    /**
     * จำนวนรถที่กำลังปฏิบัติงานวันนี้ (ตามนิยาม listActiveTrucks)
     *
     * @param  list<int>|null  $routeIds
     */
    public function countActiveTrucks(string $date, ?array $routeIds = null): int
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $date);

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        $rows = $query
            ->with(['details'])
            ->orderBy('car_id')
            ->orderBy('id')
            ->get(['id', 'car_id', 'factory_id', 'driver_id', 'route_parent_zone_id', 'inactive', 'completed_at', 'checked_in_at', 'hospital_checked_out_at', 'factory_checked_in_at']);

        if ($rows->isEmpty()) {
            return 0;
        }

        $count = 0;

        foreach ($rows->groupBy(fn (Transaction $tx) => $this->groupKey($tx)) as $txs) {
            $stats = $this->summarizeTransactions($txs);

            if ($this->isActiveTruck($stats)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return array<string, mixed>
     */
    public function truckDetail(int $carId, int $factoryId, string $date, ?array $routeIds = null): array
    {
        $txs = $this->transactionsForTruck($carId, $factoryId, $date, $routeIds);
        if ($txs->isEmpty()) {
            throw new \InvalidArgumentException('ไม่พบรายการเก็บขนของรถคันนี้ในวันที่เลือก');
        }

        $first = $txs->first();
        $checkins = $this->factoryCheckinsForDate($date);
        $visit = $this->findVisitForTruck($carId, $factoryId, $date);
        if ($visit !== null) {
            $this->visits->syncFactoryArrivalForVisit($visit);
            $visit->load(['visitTransactions:id,factory_visit_id,transaction_id,approval_status']);
        }
        $checkin = $this->resolveGroupCheckin($txs, $carId, (int) ($first->driver_id ?? 0), $checkins, $visit);
        $stats = $this->summarizeTransactions($txs);
        $phase = $this->resolveTruckPhase($stats, $visit, $checkin);
        $dashboardStatus = $this->resolveDashboardStatus($stats, $visit, $checkin);

        $approvalByTx = [];
        if ($visit !== null) {
            foreach ($visit->visitTransactions as $pivot) {
                $approvalByTx[(int) $pivot->transaction_id] = (string) $pivot->approval_status;
            }
        }

        $stops = $txs->map(function (Transaction $tx) use ($visit, $approvalByTx) {
            $txId = (int) $tx->id;
            $phase = $this->resolveStopPhaseForTruckPage(
                $tx,
                $visit,
                $approvalByTx[$txId] ?? null,
            );

            $approvalStatus = $approvalByTx[$txId] ?? null;
            $cargoDetails = $tx->details
                ->where('inactive', 0)
                ->filter(fn ($detail) => empty($detail->delete_at))
                ->sortBy('seq')
                ->values()
                ->map(fn ($detail) => [
                    'qrcode' => $detail->displayQrcode() ?? '',
                    'gross_weight' => (float) $detail->tank_waste_weight > 0
                        ? number_format((float) $detail->tank_waste_weight, 2, '.', '')
                        : '',
                ])
                ->all();

            if ($cargoDetails === []) {
                $cargoDetails = [['qrcode' => '', 'gross_weight' => '']];
            }

            return [
                'transaction_id' => $txId,
                'ref_no' => TransactionRefNo::display($tx->ref_no, $tx->id),
                'hospital_name' => $tx->hospital?->hospital_name ?? '—',
                'phase_key' => $phase['key'],
                'phase_label' => $phase['label'],
                'sum_waste_weight_kg' => round((float) $tx->details->where('inactive', 0)->sum('waste_weight'), 2),
                'in_visit' => array_key_exists($txId, $approvalByTx),
                'approval_status' => $approvalStatus,
                'cargo_details' => $cargoDetails,
                'can_edit_cargo_weights' => array_key_exists($txId, $approvalByTx)
                    && $this->canEditCargoWeightsOnTruckPage($tx, $visit, $approvalStatus),
            ];
        })->values()->all();

        $stopsPendingCheckout = $txs->filter(fn (Transaction $tx) => $this->eligibleForFactoryBulkCheckout($tx))->count();
        $hasWeighSummary = $visit !== null
            && $visit->gross_weight_kg !== null
            && $visit->tare_weight_kg !== null;

        $transactionsPending = 0;
        $transactionsApproved = 0;
        foreach ($approvalByTx as $status) {
            if ($status === FactoryVisitStatus::APPROVAL_PENDING) {
                $transactionsPending++;
            } elseif ($status === FactoryVisitStatus::APPROVAL_APPROVED) {
                $transactionsApproved++;
            }
        }
        $transactionsTotal = count($approvalByTx);
        $canApprove = $visit !== null
            && $visit->net_weight_kg !== null
            && (
                in_array($visit->status, [
                    FactoryVisitStatus::PENDING_APPROVAL,
                    FactoryVisitStatus::TARE_WEIGHED,
                    FactoryVisitStatus::APPROVED,
                ], true)
                || ($visit->status === FactoryVisitStatus::CLOSED && $transactionsPending > 0)
            );

        $displayStatus = $this->resolveTruckDisplayStatus(
            $dashboardStatus,
            $hasWeighSummary,
            $transactionsTotal,
            $transactionsApproved,
            $transactionsPending,
        );

        return [
            'car_id' => $carId,
            'car_no' => $first->car?->car_no ?? '—',
            'factory_id' => $factoryId,
            'factory_name' => $first->factory?->full_name ?? $first->factory?->shot_name ?? '—',
            'route_label' => $first->routeParentZone?->routeListLabel() ?? '—',
            'route_code_label' => $first->routeParentZone?->routeCodeLabel() ?? '—',
            'driver_name' => $first->driver?->full_name ?? '—',
            'work_date' => $date,
            'factory_checkin_at' => $checkin['at'] ?? null,
            'phase' => $phase['key'],
            'phase_label' => $phase['label'],
            'dashboard_status_key' => $dashboardStatus['key'],
            'dashboard_status_label' => $dashboardStatus['label'],
            'display_status_key' => $displayStatus['key'],
            'display_status_label' => $displayStatus['label'],
            'stops_total' => $stats['stops_total'],
            'stops_collected' => $stats['stops_collected'],
            'stops_done_factory' => $stats['stops_done_factory'],
            'stops_remaining' => $stats['stops_total'] - $stats['stops_collected'],
            'sum_waste_weight_kg' => round($stats['sum_waste_kg'], 2),
            'sum_tank_weight_kg' => round($stats['sum_tank_kg'], 2),
            'visit_id' => $visit ? (int) $visit->id : null,
            'visit_gross_weight_kg' => $visit?->gross_weight_kg !== null ? (float) $visit->gross_weight_kg : null,
            'visit_tare_weight_kg' => $visit?->tare_weight_kg !== null ? (float) $visit->tare_weight_kg : null,
            'visit_net_weight_kg' => $visit?->net_weight_kg !== null ? (float) $visit->net_weight_kg : null,
            'visit_weight_delta_kg' => $visit?->weight_delta_kg !== null ? (float) $visit->weight_delta_kg : null,
            'visit_status' => $visit?->status,
            'has_weigh_summary' => $hasWeighSummary,
            'can_approve' => $canApprove,
            'transactions_pending' => $transactionsPending,
            'transactions_approved' => $transactionsApproved,
            'transactions_total' => $transactionsTotal,
            'can_weigh' => ! $hasWeighSummary && (
                ($this->canStartTruckWeighing($stats, $visit, $checkin) && $stopsPendingCheckout === 0)
                || ($visit !== null
                    && $visit->gross_weight_kg !== null
                    && $visit->tare_weight_kg === null
                    && in_array($visit->status, [
                        FactoryVisitStatus::GROSS_WEIGHED,
                        FactoryVisitStatus::UNLOADED,
                    ], true))
            ),
            'can_check_in_at_factory' => $stopsPendingCheckout > 0,
            'stops_pending_checkout' => $stopsPendingCheckout,
            'stops' => $stops,
        ];
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, Transaction>
     */
    private function transactionsForTruck(int $carId, int $factoryId, string $date, ?array $routeIds = null): Collection
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->where('car_id', $carId)
            ->where('factory_id', $factoryId)
            ->whereDate('doc_date', $date)
            ->with(['hospital:id,hospital_name', 'car:id,car_no', 'factory:id,full_name,shot_name', 'routeParentZone:id,parent_id,applies_all_regions,parent_zone_name,parent_zone_code', 'driver:id,full_name', 'details', 'details.tank:id,qrcode,tank_code'])
            ->orderBy('id');

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        return $query->get();
    }

    private function groupKey(Transaction $tx): string
    {
        return (int) $tx->car_id.'|'.(int) $tx->factory_id.'|'.(int) $tx->route_parent_zone_id;
    }

    /**
     * @param  Collection<int, Transaction>  $txs
     * @return array{
     *   stops_total: int,
     *   stops_done_factory: int,
     *   stops_collected: int,
     *   stops_en_route: int,
     *   stops_factory_checked_in: int,
     *   stops_in_progress: int,
     *   stops_pending: int,
     *   sum_waste_kg: float,
     *   sum_tank_kg: float
     * }
     */
    private function summarizeTransactions(Collection $txs): array
    {
        $stats = [
            'stops_total' => 0,
            'stops_done_factory' => 0,
            'stops_collected' => 0,
            'stops_en_route' => 0,
            'stops_factory_checked_in' => 0,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
            'sum_waste_kg' => 0.0,
            'sum_tank_kg' => 0.0,
        ];

        foreach ($txs as $tx) {
            $stats['stops_total']++;
            if (TransactionListStatus::hasCompleted($tx)) {
                $stats['stops_done_factory']++;
            } elseif (TransactionListStatus::hasHospitalCheckedOut($tx)) {
                $stats['stops_collected']++;
                if (TransactionListStatus::hasFactoryCheckedIn($tx)) {
                    $stats['stops_factory_checked_in']++;
                } else {
                    $stats['stops_en_route']++;
                }
            } elseif (TransactionListStatus::hasOperationalActivity($tx)) {
                $stats['stops_in_progress']++;
            } else {
                $stats['stops_pending']++;
            }
            $activeDetails = $tx->details->where('inactive', 0);
            $stats['sum_waste_kg'] += (float) $activeDetails->sum('waste_weight');
            $stats['sum_tank_kg'] += (float) $activeDetails->sum('tank_weight');
        }

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $stats
     * @param  array{at: string}|null  $checkin
     * @return array{key: string, label: string}
     */
    private function resolveTruckPhase(array $stats, ?FactoryVisit $visit, ?array $checkin): array
    {
        if ($visit) {
            if (in_array($visit->status, [FactoryVisitStatus::PENDING_APPROVAL, FactoryVisitStatus::TARE_WEIGHED], true)) {
                return ['key' => 'pending_approval', 'label' => 'รออนุมัติชั่ง'];
            }
            if (in_array($visit->status, [FactoryVisitStatus::GROSS_WEIGHED, FactoryVisitStatus::UNLOADED], true)) {
                return ['key' => 'weighing', 'label' => 'กำลังชั่งน้ำหนัก'];
            }
            if ($visit->status === FactoryVisitStatus::APPROVED) {
                return ['key' => 'partial_approved', 'label' => 'อนุมัติบางรายการ'];
            }
            if ($visit->status === FactoryVisitStatus::CLOSED) {
                return ['key' => 'weighing_done', 'label' => 'ชั่งและอนุมัติแล้ว'];
            }
        }

        if ($stats['stops_done_factory'] >= $stats['stops_total'] && $stats['stops_total'] > 0) {
            return ['key' => 'done', 'label' => 'เสร็จสิ้นทุกจุด'];
        }

        if (($stats['stops_en_route'] ?? 0) > 0 && ! $this->truckHasArrivedAtFactory($stats, $visit, $checkin)) {
            return ['key' => 'en_route_factory', 'label' => 'กำลังส่งไปยังศูนย์กำจัด'];
        }

        if ($this->truckHasArrivedAtFactory($stats, $visit, $checkin)) {
            return ['key' => 'at_factory', 'label' => 'ถึงโรงกำจัด / พร้อมชั่ง'];
        }

        if ($stats['stops_in_progress'] > 0) {
            return ['key' => 'collecting', 'label' => 'กำลังเก็บขน'];
        }

        if ($checkin !== null) {
            return ['key' => 'started', 'label' => 'เริ่มงานแล้ว (เช็คอินโรงกำจัด)'];
        }

        if ($stats['stops_pending'] > 0) {
            return ['key' => 'planned', 'label' => 'มีแผนเก็บขน'];
        }

        return ['key' => 'unknown', 'label' => '—'];
    }

    /**
     * สถานะสำหรับแดชบอร์ด / ตารางรถปฏิบัติงาน
     *
     * @param  array<string, mixed>  $stats
     * @return array{key: string, label: string}
     */
    private function resolveDashboardStatus(array $stats, ?FactoryVisit $visit, ?array $checkin = null): array
    {
        if ($stats['stops_done_factory'] >= $stats['stops_total'] && $stats['stops_total'] > 0) {
            return ['key' => 'approved', 'label' => 'อนุมัติแล้ว'];
        }

        if ($visit !== null) {
            if ($visit->status === FactoryVisitStatus::CLOSED) {
                return ['key' => 'approved', 'label' => 'อนุมัติแล้ว'];
            }

            if (in_array($visit->status, [
                FactoryVisitStatus::PENDING_APPROVAL,
                FactoryVisitStatus::TARE_WEIGHED,
                FactoryVisitStatus::APPROVED,
            ], true)) {
                return ['key' => 'pending_approval', 'label' => 'รออนุมัติ'];
            }

            if ($visit->tare_weight_kg !== null) {
                return ['key' => 'pending_approval', 'label' => 'รออนุมัติ'];
            }

            if (in_array($visit->status, [
                FactoryVisitStatus::ARRIVED,
                FactoryVisitStatus::GROSS_WEIGHED,
                FactoryVisitStatus::UNLOADED,
            ], true)) {
                return ['key' => 'at_factory', 'label' => 'ถึงโรงกำจัด'];
            }
        }

        $stillCollecting = ($stats['stops_in_progress'] + $stats['stops_pending']) > 0;
        if ($stillCollecting) {
            return ['key' => 'collecting', 'label' => 'กำลังเก็บขน'];
        }

        if (($stats['stops_en_route'] ?? 0) > 0 && ! $this->truckHasArrivedAtFactory($stats, $visit, $checkin)) {
            return ['key' => 'en_route_factory', 'label' => 'กำลังส่งไปยังศูนย์กำจัด'];
        }

        return ['key' => 'at_factory', 'label' => 'ถึงโรงกำจัด'];
    }

    /**
     * รถถึงโรงกำจัดแล้ว = มีเช็คอินที่ศูนย์ / visit / รายการที่ factory_checked_in_at แล้ว
     *
     * @param  array<string, mixed>  $stats
     * @param  array{at: string, type?: string}|null  $checkin
     */
    private function truckHasArrivedAtFactory(array $stats, ?FactoryVisit $visit, ?array $checkin = null): bool
    {
        if ($visit !== null) {
            return true;
        }

        if ($checkin !== null) {
            return true;
        }

        return ($stats['stops_factory_checked_in'] ?? 0) > 0;
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    private function canStartTruckWeighing(array $stats, ?FactoryVisit $visit, ?array $checkin = null): bool
    {
        if ($stats['stops_done_factory'] >= $stats['stops_total']) {
            return false;
        }

        return $this->truckHasArrivedAtFactory($stats, $visit, $checkin);
    }

    /**
     * @param  Collection<int, Transaction>  $txs
     * @param  array<int|string, array{at: string, type: string}>  $checkins
     * @return array{at: string, type: string}|null
     */
    private function resolveGroupCheckin(Collection $txs, int $carId, int $driverId, array $checkins, ?FactoryVisit $visit): ?array
    {
        $checkin = $checkins[$carId] ?? ($driverId > 0 ? ($checkins['driver:'.$driverId] ?? null) : null);

        if ($checkin === null && $visit?->arrived_at) {
            $checkin = ['at' => $visit->arrived_at->toDateTimeString(), 'type' => 'visit'];
        }

        if ($checkin === null) {
            $factoryCheckedInAt = $txs
                ->pluck('factory_checked_in_at')
                ->filter()
                ->sort()
                ->first();

            if ($factoryCheckedInAt) {
                $checkin = ['at' => (string) $factoryCheckedInAt, 'type' => 'transaction'];
            }
        }

        return $checkin;
    }

    /**
     * @param  list<int>  $transactionIds
     * @return array<int, array{driver_name: ?string, worker_names: list<string>}>
     */
    private function personnelByTransaction(array $transactionIds): array
    {
        $transactionIds = array_values(array_unique(array_map('intval', $transactionIds)));
        if ($transactionIds === []) {
            return [];
        }

        $missing = array_values(array_filter(
            $transactionIds,
            fn (int $id) => ! array_key_exists($id, $this->personnelByTxCache),
        ));

        if ($missing !== []) {
            foreach ($this->loadPersonnelForTransactions($missing) as $txId => $row) {
                $this->personnelByTxCache[$txId] = $row;
            }
        }

        $map = [];
        foreach ($transactionIds as $txId) {
            $map[$txId] = $this->personnelByTxCache[$txId]
                ?? ['driver_name' => null, 'worker_names' => []];
        }

        return $map;
    }

    /**
     * @param  list<int>  $transactionIds
     * @return array<int, array{driver_name: ?string, worker_names: list<string>}>
     */
    private function loadPersonnelForTransactions(array $transactionIds): array
    {
        $map = [];
        foreach ($transactionIds as $txId) {
            $map[$txId] = ['driver_name' => null, 'worker_names' => []];
        }

        $userIds = [];
        $junctionRows = collect();

        if ($this->hasTransactionWorkerTable()) {
            $junctionRows = TransactionWorker::query()
                ->whereIn('transaction_id', $transactionIds)
                ->where('inactive', 0)
                ->orderBy('transaction_id')
                ->orderBy('seq')
                ->get(['transaction_id', 'user_id', 'role', 'seq']);

            foreach ($junctionRows as $row) {
                $uid = (int) $row->user_id;
                if ($uid > 0) {
                    $userIds[$uid] = true;
                }
            }
        }

        $driverIdsByTx = Transaction::query()
            ->whereIn('id', $transactionIds)
            ->whereNotNull('driver_id')
            ->pluck('driver_id', 'id');

        foreach ($driverIdsByTx as $driverId) {
            $uid = (int) $driverId;
            if ($uid > 0) {
                $userIds[$uid] = true;
            }
        }

        $usersById = $userIds === []
            ? collect()
            : User::query()
                ->whereIn('id', array_keys($userIds))
                ->get(['id', 'full_name'])
                ->keyBy('id');

        foreach ($junctionRows as $row) {
            $txId = (int) $row->transaction_id;
            $name = trim((string) ($usersById->get((int) $row->user_id)?->full_name ?? ''));
            if ($name === '') {
                continue;
            }
            if ($row->role === TransactionWorker::ROLE_DRIVER) {
                $map[$txId]['driver_name'] = $name;
            } else {
                $map[$txId]['worker_names'][] = $name;
            }
        }

        foreach ($driverIdsByTx as $txId => $driverId) {
            $name = trim((string) ($usersById->get((int) $driverId)?->full_name ?? ''));
            if ($name !== '' && empty($map[(int) $txId]['driver_name'])) {
                $map[(int) $txId]['driver_name'] = $name;
            }
        }

        return $map;
    }

    /**
     * @param  Collection<int, Transaction>  $txs
     * @param  array<int, array{driver_name: ?string, worker_names: list<string>}>  $personnelByTx
     * @return array{driver_name: string, workers_label: string, worker_names: list<string>}
     */
    private function aggregatePersonnel(Collection $txs, array $personnelByTx): array
    {
        $drivers = [];
        $workers = [];

        foreach ($txs as $tx) {
            $row = $personnelByTx[(int) $tx->id] ?? null;
            if (! $row) {
                continue;
            }
            if ($row['driver_name']) {
                $drivers[$row['driver_name']] = true;
            }
            foreach ($row['worker_names'] as $name) {
                $workers[$name] = true;
            }
        }

        if ($drivers === [] && $txs->first()?->driver?->full_name) {
            $drivers[trim((string) $txs->first()->driver->full_name)] = true;
        }

        return [
            'driver_name' => $drivers !== [] ? array_key_first($drivers) : '—',
            'workers_label' => $workers !== [] ? implode(', ', array_keys($workers)) : '—',
            'worker_names' => $workers !== [] ? array_keys($workers) : [],
        ];
    }

    /**
     * แสดงรถที่มีแผนเก็บขนวันนี้และยังไม่รับมอบครบทุกจุด (ไม่บังคับเช็คอินก่อน)
     * รวมรถที่ชั่งครบแล้วแต่ visit ยังรออนุมัติ
     *
     * @param  array<string, mixed>  $stats
     */
    private function isActiveTruck(array $stats, ?FactoryVisit $visit = null): bool
    {
        if ($stats['stops_total'] === 0) {
            return false;
        }

        if ($visit !== null && in_array($visit->status, [
            FactoryVisitStatus::PENDING_APPROVAL,
            FactoryVisitStatus::TARE_WEIGHED,
        ], true)) {
            return true;
        }

        return $stats['stops_done_factory'] < $stats['stops_total'];
    }

    /**
     * @param  list<string>  $dates
     */
    private function ensureCheckinsCached(array $dates): void
    {
        $missing = array_values(array_filter(
            $dates,
            fn (string $date) => ! array_key_exists($date, $this->checkinsByDateCache),
        ));

        if ($missing === []) {
            return;
        }

        foreach ($missing as $date) {
            $this->checkinsByDateCache[$date] = [];
        }

        $timeCol = $this->checkinTimeColumn();
        if ($timeCol === null) {
            return;
        }

        $minDate = min($missing);
        $maxDate = max($missing);

        $rows = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->whereDate($timeCol, '>=', $minDate)
            ->whereDate($timeCol, '<=', $maxDate)
            ->orderBy('id')
            ->get(['checkin_type', 'user_id', $timeCol]);

        foreach ($rows as $row) {
            $at = (string) ($row->{$timeCol} ?? '');
            if ($at === '') {
                continue;
            }

            $rowDate = Carbon::parse($at)->format('Y-m-d');
            if (! array_key_exists($rowDate, $this->checkinsByDateCache)) {
                continue;
            }

            if ($row->checkin_type === 'car') {
                $this->checkinsByDateCache[$rowDate][(int) $row->user_id] = ['at' => $at, 'type' => 'car'];
            } elseif ($row->checkin_type === 'emp') {
                $this->checkinsByDateCache[$rowDate]['driver:'.(int) $row->user_id] = ['at' => $at, 'type' => 'emp'];
            }
        }
    }

    /**
     * @return array<int|string, array{at: string, type: string}>
     */
    private function factoryCheckinsForDate(string $date): array
    {
        $this->ensureCheckinsCached([$date]);

        return $this->checkinsByDateCache[$date];
    }

    private function checkinTimeColumn(): ?string
    {
        if ($this->checkinTableExists === false) {
            return null;
        }

        if ($this->checkinTableExists === null) {
            $this->checkinTableExists = SchemaCache::hasTable('tb_checkin');
            if (! $this->checkinTableExists) {
                return null;
            }
        }

        if ($this->checkinTimeColumn === null) {
            $this->checkinTimeColumn = SchemaCache::hasColumn('tb_checkin', 'checkin_datetime')
                ? 'checkin_datetime'
                : 'checkin_time';
        }

        return $this->checkinTimeColumn;
    }

    private function hasTransactionWorkerTable(): bool
    {
        if ($this->transactionWorkerTableExists === null) {
            $this->transactionWorkerTableExists = SchemaCache::hasTable('tb_transaction_worker');
        }

        return $this->transactionWorkerTableExists;
    }

    /**
     * @param  list<string>  $dates
     * @param  list<int>|null  $routeIds
     */
    private function ensureVisitsCached(array $dates, ?array $routeIds): void
    {
        $missing = array_values(array_filter(
            $dates,
            fn (string $date) => ! array_key_exists($date, $this->visitsByDateCache),
        ));

        if ($missing === []) {
            return;
        }

        foreach ($missing as $date) {
            $this->visitsByDateCache[$date] = [];
        }

        $query = FactoryVisit::query()
            ->where('inactive', 0)
            ->where(function ($q) use ($missing) {
                foreach ($missing as $date) {
                    $q->orWhereDate('visit_date', $date);
                }
            })
            ->orderByDesc('id');

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        foreach ($query->get() as $visit) {
            $date = Carbon::parse($visit->visit_date)->format('Y-m-d');
            if (! array_key_exists($date, $this->visitsByDateCache)) {
                continue;
            }

            $this->indexVisitForTruckDate($visit, $date);
        }

        $this->indexVisitsByLinkedTransactionDocDates($missing, $routeIds);
    }

    /**
     * รอบชั่งที่เปิดวันถึงโรงกำจัด แต่รายการ doc_date วันก่อน — ผูก visit กับวันที่รายการบนหน้ารถ
     *
     * @param  list<string>  $dates
     * @param  list<int>|null  $routeIds
     */
    private function indexVisitsByLinkedTransactionDocDates(array $dates, ?array $routeIds): void
    {
        $backlogQuery = FactoryVisit::query()
            ->where('inactive', 0)
            ->whereHas('visitTransactions.transaction', function ($q) use ($dates) {
                $q->where('inactive', 0)
                    ->where(function ($dq) use ($dates) {
                        foreach ($dates as $date) {
                            $dq->orWhereDate('doc_date', $date);
                        }
                    });
            })
            ->with(['visitTransactions.transaction:id,doc_date,car_id,factory_id,inactive'])
            ->orderByDesc('id');

        if ($routeIds !== null && $routeIds !== []) {
            $backlogQuery->whereIn('route_parent_zone_id', $routeIds);
        }

        foreach ($backlogQuery->get() as $visit) {
            foreach ($visit->visitTransactions as $pivot) {
                $tx = $pivot->transaction;
                if ($tx === null || (int) $tx->inactive !== 0) {
                    continue;
                }

                if ((int) $tx->car_id !== (int) $visit->car_id
                    || (int) $tx->factory_id !== (int) $visit->factory_id) {
                    continue;
                }

                $docDate = Carbon::parse($tx->doc_date)->format('Y-m-d');
                if (! array_key_exists($docDate, $this->visitsByDateCache)) {
                    continue;
                }

                $this->indexVisitForTruckDate($visit, $docDate);
            }
        }
    }

    private function indexVisitForTruckDate(FactoryVisit $visit, string $date): void
    {
        if (! array_key_exists($date, $this->visitsByDateCache)) {
            return;
        }

        $key = (int) $visit->car_id.'|'.(int) $visit->factory_id;
        if (! isset($this->visitsByDateCache[$date][$key])) {
            $this->visitsByDateCache[$date][$key] = $visit;
        }
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return array<string, FactoryVisit>
     */
    private function visitsByCarForDate(string $date, ?array $routeIds): array
    {
        $this->ensureVisitsCached([$date], $routeIds);

        return $this->visitsByDateCache[$date];
    }

    /**
     * สถานะรายการบนหน้ารถ — หลังเช็คอินโรงกำจัดใช้สถานะ workflow โรงกำจัด
     *
     * @return array{key: string, label: string}
     */
    public function resolveStopPhaseForTruckPage(
        Transaction $tx,
        ?FactoryVisit $visit,
        ?string $approvalStatus,
    ): array {
        if (TransactionListStatus::hasCompleted($tx)) {
            return ['key' => 'factory_completed', 'label' => 'เสร็จสิ้น (ศูนย์กำจัด)'];
        }

        if ($visit !== null && $approvalStatus !== null) {
            return $this->resolveStopPhaseFromVisit($visit, $approvalStatus);
        }

        if (! TransactionListStatus::hasFactoryCheckedIn($tx)) {
            return TransactionListStatus::resolveOperationalPhase($tx);
        }

        if ($approvalStatus === FactoryVisitStatus::APPROVAL_APPROVED) {
            return ['key' => 'factory_approved', 'label' => 'อนุมัติแล้ว'];
        }

        if ($visit !== null) {
            return $this->resolveStopPhaseFromVisit($visit, $approvalStatus);
        }

        return ['key' => 'factory_checked_in', 'label' => 'เช็คอินที่โรงกำจัด'];
    }

    /**
     * @return array{key: string, label: string}
     */
    private function resolveStopPhaseFromVisit(FactoryVisit $visit, ?string $approvalStatus): array
    {
        if ($approvalStatus === FactoryVisitStatus::APPROVAL_APPROVED) {
            return ['key' => 'factory_approved', 'label' => 'อนุมัติแล้ว'];
        }

        $hasFullWeigh = $visit->gross_weight_kg !== null && $visit->tare_weight_kg !== null;

        if ($hasFullWeigh || in_array($visit->status, [
            FactoryVisitStatus::PENDING_APPROVAL,
            FactoryVisitStatus::TARE_WEIGHED,
            FactoryVisitStatus::APPROVED,
        ], true)) {
            return ['key' => 'pending_approval', 'label' => 'รออนุมัติ'];
        }

        if ($visit->status === FactoryVisitStatus::UNLOADED) {
            return ['key' => 'bins_unloaded', 'label' => 'ลงถังที่โรงกำจัดแล้ว'];
        }

        if ($visit->status === FactoryVisitStatus::GROSS_WEIGHED) {
            return ['key' => 'weighing', 'label' => 'กำลังชั่งน้ำหนัก'];
        }

        return ['key' => 'at_factory', 'label' => 'ถึงโรงกำจัด / พร้อมชั่ง'];
    }

    /**
     * แสดงปุ่มแก้ไขน้ำหนักบรรทุกบนหน้ารถ — หลังชั่งรถและอนุมัติรายการแล้ว (รวมรายการที่เสร็จสิ้นที่ศูนย์กำจัด)
     */
    public function canEditCargoWeightsOnTruckPage(
        Transaction $tx,
        ?FactoryVisit $visit,
        ?string $approvalStatus,
    ): bool {
        if ($visit === null
            || $visit->gross_weight_kg === null
            || $visit->tare_weight_kg === null
            || empty($tx->factory_checked_in_at)) {
            return false;
        }

        return $approvalStatus === FactoryVisitStatus::APPROVAL_APPROVED;
    }

    /**
     * รอบรับรถของรถคันนี้ในวันที่เลือก — รวมรอบที่ปิดแล้ว (เพื่อเปิดแก้ไขรายการที่อนุมัติแล้ว)
     */
    private function findVisitForTruck(int $carId, int $factoryId, string $date): ?FactoryVisit
    {
        $visit = FactoryVisit::query()
            ->where('inactive', 0)
            ->where('car_id', $carId)
            ->where('factory_id', $factoryId)
            ->whereDate('visit_date', $date)
            ->orderByDesc('id')
            ->first();

        if ($visit !== null) {
            return $visit;
        }

        return FactoryVisit::query()
            ->where('inactive', 0)
            ->where('car_id', $carId)
            ->where('factory_id', $factoryId)
            ->whereHas('visitTransactions.transaction', function ($q) use ($date, $carId, $factoryId) {
                $q->where('inactive', 0)
                    ->where('car_id', $carId)
                    ->where('factory_id', $factoryId)
                    ->whereDate('doc_date', $date);
            })
            ->orderByDesc('id')
            ->first();
    }

    /**
     * สถานะที่แสดงบนหน้ารถ — คำนึงชั่งแล้ว / รออนุมัติ / อนุมัติครบ
     *
     * @param  array{key: string, label: string}  $dashboardStatus
     * @return array{key: string, label: string}
     */
    public function resolveTruckDisplayStatus(
        array $dashboardStatus,
        bool $hasWeighSummary,
        int $transactionsTotal,
        int $transactionsApproved,
        int $transactionsPending,
    ): array {
        if ($hasWeighSummary) {
            if ($transactionsTotal > 0 && $transactionsApproved >= $transactionsTotal) {
                return ['key' => 'approved', 'label' => 'อนุมัติแล้ว'];
            }

            if ($transactionsPending > 0) {
                return ['key' => 'pending_approval', 'label' => 'รออนุมัติ'];
            }

            return ['key' => 'weighed_done', 'label' => 'ชั่งน้ำหนักแล้ว'];
        }

        if (($dashboardStatus['key'] ?? '') === 'weighed') {
            return ['key' => 'pending_approval', 'label' => 'รออนุมัติ'];
        }

        return [
            'key' => $dashboardStatus['key'] ?? 'unknown',
            'label' => $dashboardStatus['label'] ?? '—',
        ];
    }
}
