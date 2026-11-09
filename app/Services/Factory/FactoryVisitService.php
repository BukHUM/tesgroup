<?php

namespace App\Services\Factory;

use App\Enums\TransferShipmentStatus;
use App\Models\FactoryVisit;
use App\Models\FactoryVisitTransaction;
use App\Models\Transaction;
use App\Models\TransferShipment;
use App\Models\User;
use App\Services\TransactionCollectionStatusService;
use App\Services\TransactionEditHistoryService;
use App\Support\AuditLogRecorder;
use App\Support\FactoryOpsIndexTransactions;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use App\Support\TransactionListStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FactoryVisitService
{
    public function __construct(
        private readonly FactoryVisitWeightAggregator $weights,
        private readonly FactoryVisitPresenter $presenter,
        private readonly FactoryVisitTankDropSyncService $tankDropSync,
    ) {}

    /**
     * รายการรอบที่โรงกำจัด — คิวอนุมัติหลังชั่งทั้งคัน (วันนี้ + ค้างวันก่อน)
     *
     * @param  list<int>|null  $routeIds
     * @return list<array<string, mixed>>
     */
    public function listForDate(string $date, ?array $routeIds = null): array
    {
        $query = FactoryVisit::query()
            ->with(['factory:id,full_name,shot_name', 'car:id,car_no', 'driver:id,full_name,uname', 'routeParentZone:id,parent_zone_name,parent_zone_code'])
            ->where('inactive', 0);

        $this->constrainListToDateOrBacklog($query, $date);

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        $visits = $query
            ->orderByDesc('arrived_at')
            ->orderByDesc('id')
            ->get();

        // วันนี้ขึ้นก่อน แล้วตามด้วยค้างเก่าสุดก่อน
        $sorted = $visits->sort(function (FactoryVisit $a, FactoryVisit $b) use ($date): int {
            $aDate = $a->visit_date?->format('Y-m-d') ?? '';
            $bDate = $b->visit_date?->format('Y-m-d') ?? '';
            $aToday = $aDate === $date ? 0 : 1;
            $bToday = $bDate === $date ? 0 : 1;
            if ($aToday !== $bToday) {
                return $aToday <=> $bToday;
            }
            if ($aToday === 1 && $aDate !== $bDate) {
                return $aDate <=> $bDate;
            }
            $aArrived = $a->arrived_at?->timestamp ?? 0;
            $bArrived = $b->arrived_at?->timestamp ?? 0;

            return $bArrived <=> $aArrived;
        })->values();

        return $sorted
            ->map(function (FactoryVisit $visit) use ($date) {
                $item = $this->presenter->listItem($visit);
                $visitDate = (string) ($item['visit_date'] ?? '');
                $item['is_backlog'] = $visitDate !== '' && $visitDate < $date;

                return $item;
            })
            ->all();
    }

    /**
     * @param  Builder<FactoryVisit>|\Illuminate\Database\Query\Builder  $query
     */
    public function constrainListToDateOrBacklog($query, string $date): void
    {
        $queueStatuses = FactoryVisitStatus::opsApprovalQueueStatuses();

        $query->whereIn('status', $queueStatuses)
            ->where(function ($q) use ($date): void {
                $q->whereDate('visit_date', $date)
                    ->orWhereDate('visit_date', '<', $date);
            });

        $this->constrainListToVisibleTransactions($query, $date);
    }

    /**
     * ไม่โชว์รอบค้างที่หน้าเว็บตัดไปแล้ว (รายการขนส่งเสร็จ/inactive/ถูกลบ)
     *
     * @param  Builder<FactoryVisit>|\Illuminate\Database\Query\Builder  $query
     */
    private function constrainListToVisibleTransactions($query, string $date): void
    {
        if (
            ! SchemaCache::hasTable('tb_transaction')
            || ! SchemaCache::hasTable('tb_factory_visit_transaction')
        ) {
            return;
        }

        $query->whereExists(function ($sub) use ($date): void {
            $sub->selectRaw('1')
                ->from('tb_factory_visit_transaction as fvt')
                ->join('tb_transaction as t', 't.id', '=', 'fvt.transaction_id')
                ->whereColumn('fvt.factory_visit_id', 'tb_factory_visit.id');
            FactoryOpsIndexTransactions::constrainVisibleOnDate($sub, $date, 't');
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function show(
        int $visitId,
        ?User $viewer = null,
        bool $canUseFactoryVisitMenu = false,
    ): array {
        $visit = $this->findVisitOrFail($visitId);
        $visit->load([
            'factory:id,full_name,shot_name',
            'car:id,car_no',
            'driver:id,full_name,uname',
            'routeParentZone:id,parent_id,applies_all_regions,parent_zone_name,parent_zone_code',
            'visitTransactions.transaction.hospital:id,hospital_name',
            'visitTransactions.transaction.details.tank:id,qrcode,tank_code',
        ]);

        return $this->presenter->detail($visit, $viewer, $canUseFactoryVisitMenu);
    }

    /**
     * แก้ไขน้ำหนักบรรทุก (รวมถัง) ของรายการที่ยังรออนุมัติในรอบรับรถ
     *
     * @param  list<array{qrcode?: ?string, gross_weight: float|string}>  $detailRows
     * @return array{ok: bool, message: string}
     */
    public function updatePendingCargoWeights(
        FactoryVisit $visit,
        int $transactionId,
        array $detailRows,
        int $userId,
    ): array {
        if ($visit->gross_weight_kg === null || $visit->tare_weight_kg === null) {
            return ['ok' => false, 'message' => 'ยังไม่ได้บันทึกชั่งน้ำหนักรถ — แก้ไขน้ำหนักบรรทุกไม่ได้'];
        }

        /** @var FactoryVisitTransaction|null $pivot */
        $pivot = $visit->visitTransactions()
            ->where('transaction_id', $transactionId)
            ->first();

        if ($pivot === null) {
            return ['ok' => false, 'message' => 'รายการนี้ไม่อยู่ในรอบรับรถ'];
        }

        if ($pivot->approval_status !== FactoryVisitStatus::APPROVAL_PENDING) {
            return ['ok' => false, 'message' => 'แก้ไขน้ำหนักได้เฉพาะรายการที่รออนุมัติ — ถ้าอนุมัติแล้วต้องให้ Super Admin เปิดแก้ไขก่อน'];
        }

        $tx = $pivot->transaction()->with(['details'])->first();
        if ($tx === null || (int) $tx->inactive === 1) {
            return ['ok' => false, 'message' => 'ไม่พบรายการเก็บขน'];
        }

        $before = [
            'sum_tank' => round((float) $tx->details->where('inactive', 0)->sum('tank_weight'), 2),
            'sum_waste' => round((float) $tx->details->where('inactive', 0)->sum('waste_weight'), 2),
            'sum_gross' => round((float) $tx->details->where('inactive', 0)->sum('tank_waste_weight'), 2),
        ];

        $result = app(TransactionCollectionStatusService::class)
            ->updateFactoryCargoWeights($tx, $detailRows, $userId);

        if (($result['fnsuccess'] ?? '') !== 'true') {
            return ['ok' => false, 'message' => $result['message'] ?? 'บันทึกไม่สำเร็จ'];
        }

        $tx->refresh()->load('details');
        $after = [
            'sum_tank' => round((float) $tx->details->where('inactive', 0)->sum('tank_weight'), 2),
            'sum_waste' => round((float) $tx->details->where('inactive', 0)->sum('waste_weight'), 2),
            'sum_gross' => round((float) $tx->details->where('inactive', 0)->sum('tank_waste_weight'), 2),
        ];

        app(FactoryVisitWeightAggregator::class)
            ->refreshVisitTotals($visit)
            ->save();

        app(TransactionEditHistoryService::class)->recordFactoryCargoEdit(
            $tx,
            $before,
            $after,
            $userId,
            (int) $visit->id,
        );

        AuditLogRecorder::recordWorkflow(
            'factory_cargo_edit',
            'mobile.factory-visit.cargo-weights',
            $visit,
            [
                'transaction_id' => $transactionId,
                'before' => $before,
                'after' => $after,
            ],
        );

        return ['ok' => true, 'message' => $result['message'] ?? 'บันทึกน้ำหนักบรรทุกแล้ว'];
    }

    /**
     * เจ้าหน้าที่โรงขอ Super Admin เปิดแก้ไขรายการที่อนุมัติแล้ว
     *
     * @return array{ok: bool, message: string}
     */
    public function requestWeightEdit(
        FactoryVisit $visit,
        int $transactionId,
        string $reason,
        int $userId,
    ): array {
        /** @var FactoryVisitTransaction|null $pivot */
        $pivot = $visit->visitTransactions()
            ->where('transaction_id', $transactionId)
            ->first();

        if ($pivot === null) {
            return ['ok' => false, 'message' => 'รายการนี้ไม่อยู่ในรอบรับรถ'];
        }

        if ($pivot->approval_status !== FactoryVisitStatus::APPROVAL_APPROVED) {
            return ['ok' => false, 'message' => 'ขอแก้ไขได้เฉพาะรายการที่อนุมัติแล้ว'];
        }

        $tx = $pivot->transaction()->first();
        if ($tx === null || (int) $tx->inactive === 1) {
            return ['ok' => false, 'message' => 'ไม่พบรายการเก็บขน'];
        }

        if ((int) ($tx->request_edit_by ?? 0) > 0) {
            return ['ok' => false, 'message' => 'มีคำขอแก้ไขรอ Super Admin อยู่แล้ว'];
        }

        $note = trim($reason);
        $tx->request_edit_by = $userId;
        $tx->update_by = $userId;
        if ($note !== '') {
            $tx->note = mb_substr('ขอแก้ไขน้ำหนัก: '.$note, 0, 255);
        }
        $tx->save();

        app(TransactionEditHistoryService::class)->recordFactoryWeightEditRequest(
            $tx,
            $note,
            $userId,
            (int) $visit->id,
        );

        AuditLogRecorder::recordWorkflow(
            'factory_weight_edit_request',
            'mobile.factory-visit.request-weight-edit',
            $visit,
            [
                'transaction_id' => $transactionId,
                'reason' => $note,
            ],
        );

        return ['ok' => true, 'message' => 'ส่งคำขอแก้ไขน้ำหนักแล้ว — รอ Super Admin อนุมัติเปิดแก้ไข'];
    }

    /**
     * @param  list<int>  $transactionIds
     * @return array{ok: bool, message: string, visit?: array<string, mixed>}
     */
    public function openVisit(
        int $carId,
        int $factoryId,
        array $transactionIds,
        int $userId,
        ?string $visitDate = null,
    ): array {
        $visitDate = $visitDate ?? now()->format('Y-m-d');
        $requestedIds = array_values(array_unique(array_filter(
            array_map('intval', $transactionIds),
            static fn (int $id): bool => $id > 0,
        )));

        // Prefer today's open visit; otherwise resume any unfinished weigh for this car+factory
        // (backlog / prior visit_date) so repeat「ชั่งทั้งคัน」does not 422 as "busy".
        $existingOpen = FactoryVisit::query()
            ->where('inactive', 0)
            ->where('car_id', $carId)
            ->where('factory_id', $factoryId)
            ->exceptTransfer()
            ->whereIn('status', FactoryVisitStatus::openStatuses())
            ->orderByRaw('CASE WHEN DATE(visit_date) = ? THEN 0 ELSE 1 END', [$visitDate])
            ->orderByDesc('id')
            ->first();

        if ($existingOpen === null && $requestedIds !== []) {
            $existingOpen = FactoryVisit::query()
                ->where('inactive', 0)
                ->where('car_id', $carId)
                ->where('factory_id', $factoryId)
                ->exceptTransfer()
                ->whereIn('status', FactoryVisitStatus::openStatuses())
                ->whereHas(
                    'visitTransactions',
                    static fn ($q) => $q->whereIn('transaction_id', $requestedIds)
                )
                ->orderByDesc('id')
                ->first();
        }

        if ($existingOpen) {
            $this->syncEligibleTransactions($existingOpen, $carId, $factoryId, $visitDate);
            $this->syncFactoryArrivalOnTransactions($existingOpen->fresh());

            return [
                'ok' => true,
                'message' => 'ดำเนินการชั่งต่อจากรอบที่เปิดอยู่',
                'visit' => $this->presenter->listItem($existingOpen->fresh()),
            ];
        }

        $transactions = $this->loadEligibleTransactions($carId, $factoryId, $visitDate, $requestedIds);
        if ($transactions->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'ไม่พบรายการที่พร้อมรับเข้าโรงกำจัด — '
                    .'ตรวจว่าเก็บขนและเช็คเอาท์จากโรงพยาบาลครบแล้วหรือยัง',
            ];
        }

        $routeIds = $transactions->pluck('route_parent_zone_id')->map(fn ($id) => (int) $id)->unique()->values();
        if ($routeIds->count() > 1) {
            return ['ok' => false, 'message' => 'รายการที่เลือกอยู่คนละสายงาน — หนึ่ง visit ต่อหนึ่งสาย'];
        }

        $routeId = (int) $routeIds->first();
        $driverId = (int) ($transactions->first()->driver_id ?: $transactions->first()->resolvedDriverId() ?: 0);

        $visit = DB::transaction(function () use ($carId, $factoryId, $routeId, $driverId, $visitDate, $transactions, $userId) {
            $now = now();
            $visit = FactoryVisit::create([
                'visit_date' => $visitDate,
                'factory_id' => $factoryId,
                'car_id' => $carId,
                'driver_id' => $driverId > 0 ? $driverId : null,
                'route_parent_zone_id' => $routeId,
                'status' => FactoryVisitStatus::ARRIVED,
                'arrived_at' => $now,
                'update_by' => $userId,
            ]);

            foreach ($transactions as $transaction) {
                FactoryVisitTransaction::create([
                    'factory_visit_id' => $visit->id,
                    'transaction_id' => $transaction->id,
                    'approval_status' => FactoryVisitStatus::APPROVAL_PENDING,
                ]);
            }

            $this->weights->refreshVisitTotals($visit)->save();
            $this->syncFactoryArrivalOnTransactions($visit);

            return $visit->fresh();
        });

        return [
            'ok' => true,
            'message' => 'เปิดรอบรับรถเรียบร้อย',
            'visit' => $this->presenter->listItem($visit),
        ];
    }

    /**
     * เปิดรอบรับรถที่โรงกำจัดปลายทางให้เที่ยวส่งต่อ (คนขับกด「ส่งมอบโรงกำจัด」)
     * รถ = หัว (ถ้าไม่มีใช้พ่วง), รายการ = รายการเก็บขนทั้งหมดในเที่ยว — เปิดซ้ำคืนรอบเดิม
     *
     * @return array{ok: bool, message: string, visit?: array<string, mixed>}
     */
    public function openVisitForShipment(TransferShipment $shipment, int $userId): array
    {
        if (! in_array($shipment->status, [TransferShipmentStatus::Departed, TransferShipmentStatus::Arrived], true)) {
            return ['ok' => false, 'message' => 'เที่ยวต้องออกเดินทางจากศูนย์พักก่อน จึงส่งมอบโรงกำจัดได้'];
        }

        $factoryId = (int) $shipment->destination_factory_id;
        if ($factoryId < 1) {
            return ['ok' => false, 'message' => 'เที่ยวนี้ยังไม่ระบุโรงกำจัดปลายทาง'];
        }

        $carId = (int) ($shipment->head_car_id ?: $shipment->trailer_car_id);
        if ($carId < 1) {
            return ['ok' => false, 'message' => 'เที่ยวนี้ยังไม่ระบุทะเบียนหัวรถหรือพ่วง'];
        }

        if ($shipment->factory_visit_id) {
            $existing = FactoryVisit::query()->where('inactive', 0)->find((int) $shipment->factory_visit_id);
            if ($existing !== null) {
                if (FactoryVisitStatus::isWeighingComplete((string) $existing->status, $existing->tare_weight_kg)) {
                    return [
                        'ok' => false,
                        'message' => 'ชั่งทั้งคันครบแล้ว — รอเจ้าหน้าที่โรงกำจัดอนุมัติรับมอบ',
                    ];
                }
                if ($existing->isOpen()) {
                    return [
                        'ok' => true,
                        'message' => 'ดำเนินการชั่งต่อจากรอบที่เปิดอยู่',
                        'visit' => $this->presenter->listItem($existing),
                    ];
                }
            }
        }

        $transactionIds = $shipment->loads()
            ->active()
            ->pluck('transaction_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($transactionIds === []) {
            return ['ok' => false, 'message' => 'เที่ยวนี้ไม่มีรายการเก็บขน'];
        }

        $routeId = (int) ($shipment->route_parent_zone_id
            ?: Transaction::query()->whereIn('id', $transactionIds)->value('route_parent_zone_id'));

        $visit = DB::transaction(function () use ($shipment, $carId, $factoryId, $routeId, $transactionIds, $userId) {
            $now = now();
            $visit = FactoryVisit::create([
                'visit_date' => $now->format('Y-m-d'),
                'factory_id' => $factoryId,
                'car_id' => $carId,
                'driver_id' => $shipment->driver_id ?: null,
                'route_parent_zone_id' => $routeId,
                'status' => FactoryVisitStatus::ARRIVED,
                'arrived_at' => $now,
                'update_by' => $userId,
            ]);

            foreach ($transactionIds as $transactionId) {
                FactoryVisitTransaction::create([
                    'factory_visit_id' => $visit->id,
                    'transaction_id' => $transactionId,
                    'approval_status' => FactoryVisitStatus::APPROVAL_PENDING,
                ]);
            }

            $this->weights->refreshVisitTotals($visit)->save();
            $this->syncFactoryArrivalOnTransactions($visit);

            $shipment->factory_visit_id = (int) $visit->id;
            $shipment->status = TransferShipmentStatus::Arrived;
            $shipment->arrived_at = $shipment->arrived_at ?? $now;
            $shipment->update_by = $userId;
            $shipment->save();

            return $visit->fresh();
        });

        return [
            'ok' => true,
            'message' => 'เปิดรอบส่งมอบที่โรงกำจัดแล้ว',
            'visit' => $this->presenter->listItem($visit),
        ];
    }

    /**
     * สร้างหรือคืน visit สำหรับชั่งน้ำหนัก — ไม่ต้อง「เปิดรอบ」ด้วยมือ
     *
     * @return array{ok: bool, message: string, visit?: array<string, mixed>}
     */
    public function ensureVisitForWeighing(int $carId, int $factoryId, string $visitDate, int $userId): array
    {
        $existing = FactoryVisit::query()
            ->where('inactive', 0)
            ->where('car_id', $carId)
            ->where('factory_id', $factoryId)
            ->whereDate('visit_date', $visitDate)
            ->exceptTransfer()
            ->whereIn('status', FactoryVisitStatus::openStatuses())
            ->first();

        if ($existing) {
            $this->syncEligibleTransactions($existing, $carId, $factoryId, $visitDate);

            return [
                'ok' => true,
                'message' => 'พร้อมชั่งน้ำหนัก',
                'visit' => $this->presenter->listItem($existing->fresh()),
            ];
        }

        $eligible = $this->findEligibleForCar($carId, $factoryId, $visitDate, null);
        if ($eligible->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'ยังไม่มีรายการที่เก็บขนเสร็จและพร้อมชั่ง — '
                    .'เช็คเอาท์จากโรงพยาบาลให้ครบก่อน แล้วค่อยชั่งทั้งคัน',
            ];
        }

        return $this->openVisit(
            $carId,
            $factoryId,
            $eligible->pluck('id')->map(fn ($id) => (int) $id)->all(),
            $userId,
            $visitDate,
        );
    }

    private function syncEligibleTransactions(FactoryVisit $visit, int $carId, int $factoryId, string $visitDate): void
    {
        $attachedIds = $visit->visitTransactions()->pluck('transaction_id')->map(fn ($id) => (int) $id)->all();
        $eligible = $this->findEligibleForCar($carId, $factoryId, $visitDate, null)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $missing = array_values(array_diff($eligible, $attachedIds));
        if ($missing === []) {
            return;
        }

        foreach ($missing as $txId) {
            FactoryVisitTransaction::create([
                'factory_visit_id' => $visit->id,
                'transaction_id' => $txId,
                'approval_status' => FactoryVisitStatus::APPROVAL_PENDING,
            ]);
        }

        $this->weights->refreshVisitTotals($visit)->save();
        $this->syncFactoryArrivalOnTransactions($visit);
    }

    /**
     * รายการในรอบชั่ง = ถึงโรงกำจัดแล้ว — ให้หน้ารายการที่โรงกำจัดอัปเดตสถานะตาม visit
     */
    public function syncFactoryArrivalForVisit(FactoryVisit $visit): void
    {
        $this->syncFactoryArrivalOnTransactions($visit);
    }

    private function syncFactoryArrivalOnTransactions(FactoryVisit $visit): void
    {
        $txIds = $visit->visitTransactions()
            ->pluck('transaction_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($txIds === []) {
            return;
        }

        $at = $visit->arrived_at ?? now();

        Transaction::query()
            ->whereIn('id', $txIds)
            ->whereNull('factory_checked_in_at')
            ->whereNull('completed_at')
            ->update(['factory_checked_in_at' => $at]);
    }

    /**
     * รายการรถที่มี transaction พร้อมรับเข้าโรง (จัดกลุ่มตาม car_id)
     *
     * @param  list<int>|null  $routeIds
     * @return list<array<string, mixed>>
     */
    public function findEligibleGrouped(int $factoryId, string $visitDate, ?array $routeIds = null): array
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->where('factory_id', $factoryId)
            ->whereDate('doc_date', '<=', $visitDate)
            ->whereNotNull('hospital_checked_out_at')
            ->whereNull('completed_at');

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        $busyIds = FactoryVisitTransaction::query()
            ->whereHas('visit', fn ($q) => $q->where('inactive', 0)->whereIn('status', FactoryVisitStatus::openStatuses()))
            ->pluck('transaction_id')
            ->all();

        if ($busyIds !== []) {
            $query->whereNotIn('id', $busyIds);
        }

        $rows = $query
            ->with(['hospital:id,hospital_name', 'car:id,car_no'])
            ->orderBy('car_id')
            ->orderBy('id')
            ->get();

        $groups = [];
        foreach ($rows->groupBy('car_id') as $carId => $txs) {
            $carId = (int) $carId;
            $openVisit = FactoryVisit::query()
                ->where('inactive', 0)
                ->where('car_id', $carId)
                ->where('factory_id', $factoryId)
                ->whereDate('visit_date', $visitDate)
                ->whereIn('status', FactoryVisitStatus::openStatuses())
                ->first();

            if ($openVisit) {
                continue;
            }

            $groups[] = [
                'car_id' => $carId,
                'car_no' => $txs->first()->car?->car_no ?? '—',
                'transaction_count' => $txs->count(),
                'transactions' => $txs->map(fn (Transaction $tx) => [
                    'transaction_id' => (int) $tx->id,
                    'ref_no' => $tx->ref_no,
                    'hospital_name' => $tx->hospital?->hospital_name ?? '—',
                    'route_parent_zone_id' => (int) $tx->route_parent_zone_id,
                ])->values()->all(),
            ];
        }

        usort($groups, fn ($a, $b) => strcmp($a['car_no'], $b['car_no']));

        return $groups;
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, Transaction>
     */
    public function findEligibleForCar(int $carId, int $factoryId, string $visitDate, ?array $routeIds = null): Collection
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->where('car_id', $carId)
            ->where('factory_id', $factoryId)
            ->whereDate('doc_date', '<=', $visitDate)
            ->whereNotNull('hospital_checked_out_at')
            ->whereNull('completed_at');

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('route_parent_zone_id', $routeIds);
        }

        $busyIds = FactoryVisitTransaction::query()
            ->whereHas('visit', fn ($q) => $q->where('inactive', 0)->whereIn('status', FactoryVisitStatus::openStatuses()))
            ->pluck('transaction_id')
            ->all();

        if ($busyIds !== []) {
            $query->whereNotIn('id', $busyIds);
        }

        return $query->with('hospital:id,hospital_name')->orderBy('id')->get();
    }

    public function markUnloaded(FactoryVisit $visit, int $userId): FactoryVisit
    {
        if ($visit->gross_weight_kg === null || (float) $visit->gross_weight_kg <= 0) {
            throw new \InvalidArgumentException('ต้องชั่งรถมีของก่อนลงถัง — บันทึกน้ำหนักทั้งหมดก่อน');
        }

        if (in_array($visit->status, [
            FactoryVisitStatus::UNLOADED,
            FactoryVisitStatus::TARE_WEIGHED,
            FactoryVisitStatus::PENDING_APPROVAL,
            FactoryVisitStatus::APPROVED,
            FactoryVisitStatus::CLOSED,
        ], true)) {
            $this->tankDropSync->syncFromVisit($visit, $userId);

            return $visit->fresh();
        }

        if (! in_array($visit->status, [
            FactoryVisitStatus::ARRIVED,
            FactoryVisitStatus::GROSS_WEIGHED,
        ], true)) {
            throw new \InvalidArgumentException(
                'ไม่สามารถบันทึกลงถังในสถานะ '.$visit->statusLabel().' — ชั่งรถมีของก่อน'
            );
        }

        $visit->status = FactoryVisitStatus::UNLOADED;
        $visit->update_by = $userId;
        $this->weights->refreshVisitTotals($visit)->save();
        $this->tankDropSync->syncFromVisit($visit->fresh(), $userId);
        $this->syncFactoryArrivalOnTransactions($visit);

        return $visit->fresh();
    }

    public function findVisitOrFail(int $id): FactoryVisit
    {
        $visit = FactoryVisit::query()->where('inactive', 0)->find($id);
        if (! $visit) {
            throw new \InvalidArgumentException('ไม่พบรอบรับรถ');
        }

        return $visit;
    }

    /**
     * @param  list<int>  $transactionIds
     * @return Collection<int, Transaction>
     */
    private function loadEligibleTransactions(int $carId, int $factoryId, string $visitDate, array $transactionIds): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $transactionIds)));
        if ($ids === []) {
            return collect();
        }

        $transactions = Transaction::query()
            ->whereIn('id', $ids)
            ->get();

        // Mobile FAC lists (esp. demo/admin) may mix cars/factories. Keep only
        // the coherent subset for this visit instead of hard-failing the batch.
        $transactions = $transactions
            ->filter(static function (Transaction $transaction) use ($carId, $factoryId): bool {
                return (int) $transaction->car_id === $carId
                    && (int) $transaction->factory_id === $factoryId;
            })
            ->values();

        if ($transactions->isEmpty()) {
            throw new \InvalidArgumentException('รายการไม่ตรงกับรถที่เลือก');
        }

        $busyIds = FactoryVisitTransaction::query()
            ->whereIn('transaction_id', $transactions->pluck('id')->all())
            ->whereHas('visit', fn ($q) => $q->where('inactive', 0)->whereIn('status', FactoryVisitStatus::openStatuses()))
            ->pluck('transaction_id')
            ->map(static fn ($id) => (int) $id)
            ->all();
        $busyLookup = array_fill_keys($busyIds, true);

        $kept = collect();
        foreach ($transactions as $transaction) {
            if ((int) $transaction->inactive === 1) {
                continue;
            }
            $docDate = Carbon::parse($transaction->doc_date)->format('Y-m-d');
            if ($docDate > $visitDate) {
                continue;
            }
            if (! $transaction->hospital_checked_out_at) {
                continue;
            }
            if ($transaction->completed_at || TransactionListStatus::hasCompleted($transaction)) {
                continue;
            }
            if (isset($busyLookup[(int) $transaction->id])) {
                continue;
            }
            $kept->push($transaction);
        }

        if ($kept->isEmpty()) {
            if ($busyIds !== []) {
                throw new \InvalidArgumentException(
                    'รายการเหล่านี้อยู่ในรอบรับรถที่เปิดอยู่แล้ว — '
                    .'เปิดจากรายการรอบชั่งที่ค้าง หรือปิดรอบเดิมก่อน'
                );
            }

            throw new \InvalidArgumentException(
                'ไม่พบรายการที่พร้อมรับเข้าโรงกำจัด — '
                .'ตรวจว่าเก็บขนและเช็คเอาท์จากโรงพยาบาลครบแล้วหรือยัง'
            );
        }

        return $kept->values();
    }
}
