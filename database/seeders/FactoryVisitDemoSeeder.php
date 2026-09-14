<?php

namespace Database\Seeders;

use App\Models\FactoryVisit;
use App\Models\TransactionWorker;
use App\Services\Factory\FactoryApprovalService;
use App\Services\Factory\FactoryVisitService;
use App\Services\Factory\FactoryVisitWorkflowCleaner;
use App\Services\Factory\FactoryWeighingService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo factory-visit workflow for dashboard / web UI.
 * Uses real hospital, car, factory names already in the database.
 *
 * Run:
 *   FACTORY_VISIT_DEMO_SEED=true php artisan db:seed --class=FactoryVisitDemoSeeder
 *
 * Idempotent: purges ref_no LIKE 'FV-DEMO-%' and linked visits first.
 */
class FactoryVisitDemoSeeder extends Seeder
{
    public const REF_PREFIX = 'FV-DEMO-';

    public function run(): void
    {
        if (! $this->allowedToRun()) {
            $this->command?->warn(
                'FactoryVisitDemoSeeder skipped. Set FACTORY_VISIT_DEMO_SEED=true or run in APP_ENV=local.'
            );

            return;
        }

        if (! Schema::hasTable('tb_factory_visit')) {
            $this->command?->error('Run factory visit migration first.');

            return;
        }

        $ctx = $this->resolveContext();
        if ($ctx === null) {
            $this->command?->error('Not enough master data (factory/hospital/car) to seed.');

            return;
        }

        DB::transaction(function () use ($ctx) {
            $this->purgeDemoData();

            $adminId = (int) (DB::table('tb_user')->where('inactive', 0)->orderBy('id')->value('id') ?? 1);
            $today = Carbon::today()->toDateString();
            $now = now();

            /** @var FactoryVisitService $visits */
            $visits = app(FactoryVisitService::class);
            /** @var FactoryWeighingService $weighing */
            $weighing = app(FactoryWeighingService::class);
            /** @var FactoryApprovalService $approval */
            $approval = app(FactoryApprovalService::class);

            $scenarios = [
                [
                    'car' => 0,
                    'stops' => [
                        ['h' => 0, 'w' => 120, 'phase' => 'pending'],
                        ['h' => 1, 'w' => 150, 'phase' => 'collecting'],
                        ['h' => 2, 'w' => 180, 'phase' => 'collected'],
                    ],
                ],
                [
                    'car' => 1,
                    'stops' => [
                        ['h' => 3, 'w' => 200, 'phase' => 'collected'],
                        ['h' => 4, 'w' => 180, 'phase' => 'collected'],
                    ],
                ],
                [
                    'car' => 2,
                    'stops' => [
                        ['h' => 0, 'w' => 250, 'phase' => 'collected'],
                        ['h' => 1, 'w' => 270, 'phase' => 'collected'],
                    ],
                    'weigh' => ['gross' => 9200, 'tare' => 8680],
                ],
                [
                    'car' => 3,
                    'stops' => [
                        ['h' => 2, 'w' => 300, 'phase' => 'collected'],
                        ['h' => 3, 'w' => 280, 'phase' => 'collected'],
                    ],
                    'weigh' => ['gross' => 11000, 'tare' => 10420, 'approve_first' => true],
                ],
                [
                    'car' => 4,
                    'skip_checkin' => true,
                    'stops' => [
                        ['h' => 4, 'w' => 160, 'phase' => 'pending'],
                        ['h' => 5, 'w' => 175, 'phase' => 'pending'],
                    ],
                ],
            ];

            $seq = 0;
            foreach ($scenarios as $scenario) {
                $car = $ctx['cars'][$scenario['car']] ?? null;
                if (! $car) {
                    continue;
                }

                $personnel = $this->personnelForCar($ctx, (int) $scenario['car']);

                if (empty($scenario['skip_checkin'])) {
                    $this->seedFactoryCheckin((int) $car['id'], $adminId, $now->copy()->subHours(4));
                }

                $txIds = [];
                foreach ($scenario['stops'] as $stop) {
                    $hospital = $ctx['hospitals'][$stop['h']] ?? null;
                    if (! $hospital) {
                        continue;
                    }

                    $seq++;
                    $txIds[] = $this->insertDemoTransaction(
                        $ctx,
                        $car,
                        $hospital,
                        (float) $stop['w'],
                        (string) $stop['phase'],
                        self::REF_PREFIX.$today.'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
                        $today,
                        $adminId,
                        $now,
                        $personnel['driver_id'],
                        $personnel['worker_ids'],
                    );
                }

                if ($txIds === [] || empty($scenario['weigh'])) {
                    continue;
                }

                $ensure = $visits->ensureVisitForWeighing(
                    (int) $car['id'],
                    (int) $ctx['factory_id'],
                    $today,
                    $adminId,
                );
                if (! ($ensure['ok'] ?? false)) {
                    throw new \RuntimeException($ensure['message'] ?? 'ensureVisitForWeighing failed');
                }

                $visit = FactoryVisit::query()->find((int) $ensure['visit']['id']);
                if (! $visit) {
                    continue;
                }

                $weighing->recordGross($visit, (float) $scenario['weigh']['gross'], $adminId);
                $visit = $visit->fresh();
                $weighing->recordTare($visit, (float) $scenario['weigh']['tare'], $adminId);
                $visit = $visit->fresh();

                if (! empty($scenario['weigh']['approve_first'])) {
                    $demoPng = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
                    $approval->approve(
                        $visit,
                        [(int) $txIds[0]],
                        $adminId,
                        'Demo Factory Ops',
                        $demoPng,
                    );
                }
            }
        });

        $txCount = DB::table('tb_transaction')->where('ref_no', 'like', self::REF_PREFIX.'%')->count();
        $visitCount = DB::table('tb_factory_visit')
            ->whereDate('visit_date', Carbon::today())
            ->where('inactive', 0)
            ->count();

        $this->command?->info("FactoryVisitDemoSeeder: {$txCount} transactions, {$visitCount} visits today.");
    }

    protected function allowedToRun(): bool
    {
        if (filter_var(env('FACTORY_VISIT_DEMO_SEED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        return app()->environment('local');
    }

    protected function purgeDemoData(): void
    {
        app(FactoryVisitWorkflowCleaner::class)->clear(null, 'demo');
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array{id: int, car_no: string}  $car
     * @param  array{id: int, name: string}  $hospital
     * @param  list<int>  $workerIds
     */
    protected function insertDemoTransaction(
        array $ctx,
        array $car,
        array $hospital,
        float $wasteKg,
        string $phase,
        string $refNo,
        string $today,
        int $adminId,
        \Carbon\Carbon $now,
        int $driverId,
        array $workerIds,
    ): int {
        $departure = null;
        $checkedIn = null;
        $checkedOut = null;

        if ($phase === 'collecting') {
            $departure = $now->copy()->subHours(2);
            $checkedIn = $now->copy()->subHour();
        } elseif ($phase === 'collected') {
            $departure = $now->copy()->subHours(3);
            $checkedIn = $now->copy()->subHours(2);
            $checkedOut = $now->copy()->subHour();
        }

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'ref_no' => $refNo,
            'hospital_id' => $hospital['id'],
            'route_parent_zone_id' => $ctx['route_id'],
            'factory_id' => $ctx['factory_id'],
            'driver_id' => $driverId,
            'car_id' => $car['id'],
            'waste_type_id' => $ctx['waste_type_id'],
            'note' => 'seed:FactoryVisitDemoSeeder',
            'ref_transaction_id' => null,
            'created_by' => $adminId,
            'request_edit_by' => null,
            'approve_edit_by' => null,
            'edit_by' => null,
            'new_transaction_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
            'time_in' => '090000',
            'time_out' => '113000',
            'departure_started_at' => $departure,
            'checked_in_at' => $checkedIn,
            'hospital_checked_out_at' => $checkedOut,
            'completed_at' => null,
            'tankcar' => 'N',
            'qty' => 2,
            'plan_id' => null,
            'plan_group' => null,
            'contract_id' => null,
            'tn_contract_id' => null,
            'update_by' => null,
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txId,
            'inactive' => 0,
            'seq' => 1,
            'waste_type_id' => $ctx['waste_type_id'],
            'qr_id' => $ctx['qr_id'] > 0 ? $ctx['qr_id'] : 1,
            'tank_weight' => round($wasteKg * 0.15, 2),
            'waste_weight' => $wasteKg,
            'tank_waste_weight' => round($wasteKg * 1.15, 2),
            'is_scan' => 'N',
            'update_by' => $adminId,
            'delete_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->seedTransactionPersonnel($txId, $driverId, $workerIds, $now);

        return $txId;
    }

    /**
     * @param  list<int>  $workerIds
     */
    protected function seedTransactionPersonnel(int $transactionId, int $driverId, array $workerIds, \Carbon\Carbon $now): void
    {
        if (! Schema::hasTable('tb_transaction_worker')) {
            return;
        }

        $rows = [];
        if ($driverId > 0) {
            $rows[] = [
                'transaction_id' => $transactionId,
                'user_id' => $driverId,
                'role' => TransactionWorker::ROLE_DRIVER,
                'seq' => 1,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $seq = 0;
        foreach ($workerIds as $workerId) {
            $workerId = (int) $workerId;
            if ($workerId <= 0 || $workerId === $driverId) {
                continue;
            }
            $seq++;
            $rows[] = [
                'transaction_id' => $transactionId,
                'user_id' => $workerId,
                'role' => TransactionWorker::ROLE_WORKER,
                'seq' => $seq,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('tb_transaction_worker')->insert($rows);
        }
    }

    /**
     * คนขับและพนักงานเก็บขนต่อรถ — คนละคันไม่ซ้ำคนขับ
     *
     * @param  array<string, mixed>  $ctx
     * @return array{driver_id: int, worker_ids: list<int>}
     */
    protected function personnelForCar(array $ctx, int $carIndex): array
    {
        $drivers = $ctx['drivers'] ?? [];
        $workers = $ctx['workers'] ?? [];

        $driverId = 0;
        if ($drivers !== []) {
            $driver = $drivers[$carIndex % count($drivers)];
            $driverId = (int) ($driver['id'] ?? 0);
        }

        $workerIds = [];
        if ($workers !== []) {
            $start = ($carIndex * 2) % count($workers);
            for ($i = 0; $i < 2; $i++) {
                $workerId = (int) ($workers[($start + $i) % count($workers)]['id'] ?? 0);
                if ($workerId > 0 && $workerId !== $driverId) {
                    $workerIds[] = $workerId;
                }
            }
            $workerIds = array_values(array_unique($workerIds));
        }

        return [
            'driver_id' => $driverId,
            'worker_ids' => $workerIds,
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    protected function resolveDriverPool(int $factoryId, int $minimum = 6): array
    {
        $drivers = DB::table('tb_transaction as t')
            ->join('tb_user as u', 'u.id', '=', 't.driver_id')
            ->where('t.factory_id', $factoryId)
            ->where('t.inactive', 0)
            ->where('t.driver_id', '>', 0)
            ->where('u.inactive', 0)
            ->whereNotNull('u.full_name')
            ->where('u.full_name', '!=', '')
            ->select('t.driver_id as id', DB::raw('max(u.full_name) as name'))
            ->groupBy('t.driver_id')
            ->orderByDesc(DB::raw('count(*)'))
            ->limit(20)
            ->get()
            ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->name])
            ->values()
            ->all();

        if (count($drivers) < $minimum) {
            $existingIds = array_column($drivers, 'id');
            $extra = DB::table('tb_user')
                ->where('inactive', 0)
                ->whereNotNull('full_name')
                ->where('full_name', '!=', '')
                ->where('full_name', 'not like', '%Co., Ltd.%')
                ->where('full_name', '!=', 'Marketing')
                ->when($existingIds !== [], fn ($q) => $q->whereNotIn('id', $existingIds))
                ->orderBy('full_name')
                ->limit($minimum - count($drivers))
                ->get(['id', 'full_name'])
                ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->full_name])
                ->all();
            $drivers = array_merge($drivers, $extra);
        }

        return $drivers;
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    protected function resolveWorkerPool(int $factoryId, int $minimum = 12): array
    {
        $workers = [];

        if (Schema::hasTable('tb_transaction_worker')) {
            $workers = DB::table('tb_transaction_worker as tw')
                ->join('tb_transaction as t', 't.id', '=', 'tw.transaction_id')
                ->join('tb_user as u', 'u.id', '=', 'tw.user_id')
                ->where('t.factory_id', $factoryId)
                ->where('tw.role', TransactionWorker::ROLE_WORKER)
                ->where('tw.inactive', 0)
                ->where('u.inactive', 0)
                ->whereNotNull('u.full_name')
                ->where('u.full_name', '!=', '')
                ->select('tw.user_id as id', DB::raw('max(u.full_name) as name'))
                ->groupBy('tw.user_id')
                ->orderByDesc(DB::raw('count(*)'))
                ->limit(30)
                ->get()
                ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->name])
                ->values()
                ->all();
        }

        if (count($workers) < $minimum) {
            $existingIds = array_column($workers, 'id');
            $extra = DB::table('tb_user')
                ->where('inactive', 0)
                ->whereNotNull('full_name')
                ->where('full_name', '!=', '')
                ->where('full_name', 'not like', '%Co., Ltd.%')
                ->where('full_name', '!=', 'Marketing')
                ->when($existingIds !== [], fn ($q) => $q->whereNotIn('id', $existingIds))
                ->orderBy('full_name')
                ->offset(count($existingIds))
                ->limit($minimum - count($workers))
                ->get(['id', 'full_name'])
                ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->full_name])
                ->all();
            $workers = array_merge($workers, $extra);
        }

        return $workers;
    }

    protected function seedFactoryCheckin(int $carId, int $adminId, \Carbon\Carbon $at): void
    {
        if (! Schema::hasTable('tb_checkin')) {
            return;
        }

        $timeCol = Schema::hasColumn('tb_checkin', 'checkin_datetime') ? 'checkin_datetime' : 'checkin_time';
        $row = [
            'inactive' => 0,
            'user_id' => $carId,
            'transaction_id' => null,
            'checkin_type' => 'car',
            $timeCol => $at,
            'latitude' => null,
            'longitude' => null,
            'location' => 'seed:FactoryVisitDemoSeeder',
            'note' => 'seed:FactoryVisitDemoSeeder',
            'update_by' => $adminId,
            'created_at' => $at,
            'updated_at' => $at,
        ];
        if ($timeCol === 'checkin_datetime' && Schema::hasColumn('tb_checkin', 'checkin_time')) {
            $row['checkin_time'] = $at;
        }

        DB::table('tb_checkin')->insert($row);
    }

    /**
     * @return array{
     *   factory_id: int,
     *   route_id: int,
     *   waste_type_id: int,
     *   qr_id: int,
     *   drivers: list<array{id: int, name: string}>,
     *   workers: list<array{id: int, name: string}>,
     *   hospitals: list<array{id: int, name: string}>,
     *   cars: list<array{id: int, car_no: string}>
     * }|null
     */
    protected function resolveContext(): ?array
    {
        $routeId = $this->resolveSeedRouteId();
        if ($routeId <= 0) {
            return null;
        }

        $factoryRow = DB::table('tb_transaction')
            ->where('route_parent_zone_id', $routeId)
            ->where('inactive', 0)
            ->selectRaw('factory_id, count(*) as c')
            ->groupBy('factory_id')
            ->orderByDesc('c')
            ->first();

        $factoryId = (int) ($factoryRow->factory_id ?? 0);
        if ($factoryId <= 0) {
            $factoryId = (int) (DB::table('tb_factory')->where('inactive', 0)->orderBy('id')->value('id') ?? 0);
        }
        if ($factoryId <= 0) {
            return null;
        }

        $hospitals = DB::table('tb_transaction as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->where('t.route_parent_zone_id', $routeId)
            ->where('t.inactive', 0)
            ->where('h.inactive', 0)
            ->select('h.id', 'h.hospital_name')
            ->groupBy('h.id', 'h.hospital_name')
            ->orderByDesc(DB::raw('count(*)'))
            ->limit(8)
            ->get()
            ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->hospital_name])
            ->values()
            ->all();

        if (count($hospitals) < 3) {
            $hospitals = DB::table('tb_transaction as t')
                ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
                ->where('t.factory_id', $factoryId)
                ->where('t.inactive', 0)
                ->where('h.inactive', 0)
                ->select('h.id', 'h.hospital_name')
                ->groupBy('h.id', 'h.hospital_name')
                ->orderByDesc(DB::raw('count(*)'))
                ->limit(8)
                ->get()
                ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->hospital_name])
                ->values()
                ->all();
        }

        if (count($hospitals) < 3) {
            $hospitals = DB::table('tb_hospital')
                ->where('inactive', 0)
                ->orderBy('hospital_name')
                ->limit(8)
                ->get(['id', 'hospital_name'])
                ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->hospital_name])
                ->all();
        }

        $cars = DB::table('tb_transaction as t')
            ->join('tb_car as c', 'c.id', '=', 't.car_id')
            ->where('t.factory_id', $factoryId)
            ->where('t.inactive', 0)
            ->where('c.inactive', 0)
            ->where('c.car_no', '!=', 'N/A-SYSTEM')
            ->select('c.id', 'c.car_no')
            ->groupBy('c.id', 'c.car_no')
            ->orderByDesc(DB::raw('count(*)'))
            ->limit(6)
            ->get()
            ->map(fn ($r) => ['id' => (int) $r->id, 'car_no' => (string) $r->car_no])
            ->values()
            ->all();

        if (count($cars) < 2) {
            $cars = DB::table('tb_car')
                ->where('inactive', 0)
                ->where('car_no', '!=', 'N/A-SYSTEM')
                ->orderBy('car_no')
                ->limit(6)
                ->get(['id', 'car_no'])
                ->map(fn ($r) => ['id' => (int) $r->id, 'car_no' => (string) $r->car_no])
                ->all();
        }

        if ($hospitals === [] || $cars === []) {
            return null;
        }

        $drivers = $this->resolveDriverPool($factoryId);
        $workers = $this->resolveWorkerPool($factoryId);

        $wasteTypeId = (int) (DB::table('tb_transaction')
            ->where('factory_id', $factoryId)
            ->whereNotNull('waste_type_id')
            ->value('waste_type_id') ?? DB::table('tb_waste_type')->where('inactive', 0)->orderBy('id')->value('id') ?? 1);

        $qrId = (int) (DB::table('tb_transaction_dtl')
            ->where('inactive', 0)
            ->whereNotNull('qr_id')
            ->where('qr_id', '>', 0)
            ->value('qr_id') ?? 0);

        if ($qrId <= 0 && Schema::hasTable('tb_tank_qrcode')) {
            $qrId = (int) (DB::table('tb_tank_qrcode')->where('inactive', 0)->orderBy('id')->value('id') ?? 0);
        }

        $factoryName = DB::table('tb_factory')->where('id', $factoryId)->value('full_name');
        $routeName = DB::table('tb_parent_zone')->where('id', $routeId)->value('parent_zone_name');
        $this->command?->info("Context: factory {$factoryId} ({$factoryName}), route {$routeId} ({$routeName})");
        $this->command?->info('Personnel pool: '.count($drivers).' drivers, '.count($workers).' workers');

        return [
            'factory_id' => $factoryId,
            'route_id' => $routeId,
            'waste_type_id' => $wasteTypeId,
            'qr_id' => $qrId,
            'drivers' => $drivers,
            'workers' => $workers,
            'hospitals' => $hospitals,
            'cars' => $cars,
        ];
    }

    /**
     * เลือกสายที่ staff ใช้งานจริงก่อน (tb_user_parent_zone) — ไม่ใช่แค่สายที่มี tx มากสุด
     */
    protected function resolveSeedRouteId(): int
    {
        if (Schema::hasTable('tb_user_parent_zone')) {
            $assigned = DB::table('tb_user_parent_zone')
                ->selectRaw('parent_zone_id, count(*) as c')
                ->groupBy('parent_zone_id')
                ->orderByDesc('c')
                ->first();

            if ($assigned && (int) $assigned->parent_zone_id > 0) {
                return (int) $assigned->parent_zone_id;
            }
        }

        return (int) (DB::table('tb_transaction')
            ->where('inactive', 0)
            ->whereNotNull('route_parent_zone_id')
            ->selectRaw('route_parent_zone_id, count(*) as c')
            ->groupBy('route_parent_zone_id')
            ->orderByDesc('c')
            ->value('route_parent_zone_id') ?? 0);
    }
}
