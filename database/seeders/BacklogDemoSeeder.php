<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * งานค้าง demo 5 รายการ — โรงพยาบาลเดียว (default: แคร์ยู คลินิกเวชกรรม สาย 02)
 * ใช้ทดสอบเลือกหลายรายการแล้วรวมกับวันนี้/วันอื่น
 *
 * Run:
 *   BACKLOG_DEMO_SEED=true php artisan db:seed --class=BacklogDemoSeeder
 *
 * Optional: BACKLOG_DEMO_HOSPITAL_ID=1259
 *
 * Idempotent: ลบ ref_no LIKE 'BL-DEMO-%' แล้ว seed ใหม่
 */
class BacklogDemoSeeder extends Seeder
{
    public const REF_PREFIX = 'BL-DEMO-';

    public const ROW_COUNT = 5;

    /** ค้นหา รพ. จากชื่อ (override ด้วย BACKLOG_DEMO_HOSPITAL_ID) */
    private const DEFAULT_HOSPITAL_NAME_LIKE = '%แคร์ยู%';

    /** คนขับจากรูป transaction show — นายธันวา ทองขาว */
    private const PREFERRED_DRIVER_ID = 590389;

    public function run(): void
    {
        if (! $this->allowedToRun()) {
            $this->command?->warn(
                'BacklogDemoSeeder skipped. Set BACKLOG_DEMO_SEED=true or run in APP_ENV=local.'
            );

            return;
        }

        if (! Schema::hasTable('tb_transaction')) {
            $this->command?->error('Table tb_transaction not found. Run migrations first.');

            return;
        }

        $template = $this->resolveHospitalTemplate();
        if ($template === null) {
            $this->command?->error(
                'Hospital not found. Set BACKLOG_DEMO_HOSPITAL_ID or ensure "'.self::DEFAULT_HOSPITAL_NAME_LIKE.'" exists with route + driver.'
            );

            return;
        }

        DB::transaction(function () use ($template) {
            $this->purgeDemoRows();

            $adminId = (int) (DB::table('tb_user')->where('inactive', 0)->orderBy('id')->value('id') ?? 1);
            $today = Carbon::today();
            $routeId = (int) ($template->route_parent_zone_id ?: $template->hospital_route_id);

            for ($seq = 1; $seq <= self::ROW_COUNT; $seq++) {
                $daysAgo = $seq + 1;
                $docDate = $today->copy()->subDays($daysAgo)->toDateString();
                $refNo = self::REF_PREFIX.$today->format('Ymd').'-'.str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
                if (strlen($refNo) > 25) {
                    $refNo = substr($refNo, 0, 25);
                }

                $now = now();
                $insert = [
                    'inactive' => 0,
                    'doc_date' => $docDate,
                    'ref_no' => $refNo,
                    'hospital_id' => (int) $template->hospital_id,
                    'factory_id' => (int) $template->factory_id,
                    'driver_id' => (int) $template->driver_id,
                    'car_id' => max(1, (int) $template->car_id),
                    'waste_type_id' => max(1, (int) $template->waste_type_id),
                    'note' => 'seed:BacklogDemoSeeder — งานค้าง '.$docDate.' (ทดสอบรวมวัน)',
                    'created_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'time_in' => $this->normalizeTimeField($template->time_in ?? null, '100000'),
                    'time_out' => $this->normalizeTimeField($template->time_out ?? null, '110000'),
                    'tankcar' => $template->tankcar ?? 'Y',
                    'qty' => (int) ($template->qty ?? 1),
                ];

                if (Schema::hasColumn('tb_transaction', 'tank_ids')) {
                    $insert['tank_ids'] = $template->tank_ids ?? null;
                }

                if ($routeId > 0 && Schema::hasColumn('tb_transaction', 'route_parent_zone_id')) {
                    $insert['route_parent_zone_id'] = $routeId;
                }

                foreach (['checked_in_at', 'departure_started_at', 'completed_at', 'hospital_checked_out_at', 'backlog_resolved_at', 'merged_into_transaction_id'] as $nullCol) {
                    if (Schema::hasColumn('tb_transaction', $nullCol)) {
                        $insert[$nullCol] = null;
                    }
                }

                for ($w = 1; $w <= 5; $w++) {
                    $col = 'worker_id'.$w;
                    if (Schema::hasColumn('tb_transaction', $col)) {
                        $insert[$col] = $template->{$col} ?? null;
                    }
                }

                DB::table('tb_transaction')->insert($insert);
            }
        });

        $todayStr = Carbon::today()->toDateString();
        $count = DB::table('tb_transaction')->where('ref_no', 'like', self::REF_PREFIX.'%')->count();
        $backlogCount = DB::table('tb_transaction')
            ->where('ref_no', 'like', self::REF_PREFIX.'%')
            ->where('inactive', 0)
            ->whereNull('completed_at')
            ->whereNull('backlog_resolved_at')
            ->whereDate('doc_date', '<', $todayStr)
            ->count();

        $this->command?->info("BacklogDemoSeeder: {$count} rows for {$template->hospital_name} (backlog-eligible: {$backlogCount}).");

        foreach ($this->summarizeRows() as $line) {
            $this->command?->line('  · '.$line);
        }
    }

    protected function allowedToRun(): bool
    {
        if (filter_var(env('BACKLOG_DEMO_SEED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        return app()->environment('local');
    }

    protected function purgeDemoRows(): void
    {
        DB::table('tb_transaction')->where('ref_no', 'like', self::REF_PREFIX.'%')->delete();
    }

    protected function resolveHospitalTemplate(): ?object
    {
        $hospitalId = (int) env('BACKLOG_DEMO_HOSPITAL_ID', 0);

        $hospitalQuery = DB::table('tb_hospital as h')
            ->join('tb_parent_zone as pz', 'pz.id', '=', 'h.parent_zone_id')
            ->where('h.inactive', 0)
            ->where('pz.inactive', 0);

        if ($hospitalId > 0) {
            $hospitalQuery->where('h.id', $hospitalId);
        } else {
            $hospitalQuery->where('h.hospital_name', 'like', self::DEFAULT_HOSPITAL_NAME_LIKE);
        }

        $hospital = $hospitalQuery
            ->orderBy('h.id')
            ->first([
                'h.id as hospital_id',
                'h.hospital_name',
                'h.parent_zone_id as hospital_route_id',
                'pz.parent_zone_code as route_code',
            ]);

        if ($hospital === null) {
            return null;
        }

        $hid = (int) $hospital->hospital_id;
        $routeId = (int) $hospital->hospital_route_id;

        $latestTx = DB::table('tb_transaction')
            ->where('hospital_id', $hid)
            ->where('inactive', 0)
            ->orderByDesc('id')
            ->first();

        $driverId = self::PREFERRED_DRIVER_ID;
        if (! $this->driverStillActive($driverId)) {
            $driverId = (int) ($latestTx->driver_id ?? 0);
        }
        if ($driverId <= 0 || ! $this->driverStillActive($driverId)) {
            $driverId = $this->resolveDriverForRoute($routeId) ?? 0;
        }
        if ($driverId <= 0) {
            return null;
        }

        $factoryWaste = $this->factoryAndWasteFromRecentTransaction($hid);
        if ($factoryWaste === []) {
            $factoryWaste = $this->defaultFactoryAndWaste();
        }
        if ($factoryWaste === []) {
            return null;
        }

        return (object) [
            'hospital_id' => $hid,
            'hospital_name' => $hospital->hospital_name,
            'hospital_route_id' => $routeId,
            'route_parent_zone_id' => $routeId,
            'route_code' => $hospital->route_code,
            'driver_id' => $driverId,
            'factory_id' => $factoryWaste['factory_id'],
            'waste_type_id' => $factoryWaste['waste_type_id'],
            'car_id' => $latestTx ? max(1, (int) $latestTx->car_id) : $this->resolveCarForRoute($routeId),
            'time_in' => $latestTx->time_in ?? '100000',
            'time_out' => $latestTx->time_out ?? '110000',
            'tankcar' => $latestTx->tankcar ?? 'Y',
            'qty' => $latestTx->qty ?? 1,
        ];
    }

    protected function resolveDriverForRoute(int $routeId): ?int
    {
        if ($routeId <= 0 || ! Schema::hasTable('tb_user_parent_zone')) {
            return null;
        }

        $driverId = DB::table('tb_user_parent_zone as upz')
            ->join('tb_user as u', fn ($j) => $j->on('u.id', '=', 'upz.user_id')->where('u.inactive', 0))
            ->where('upz.parent_zone_id', $routeId)
            ->orderBy('u.id')
            ->value('u.id');

        return $driverId ? (int) $driverId : null;
    }

    protected function resolveCarForRoute(int $routeId): int
    {
        if (Schema::hasTable('tb_car_parent_zone')) {
            $carId = DB::table('tb_car_parent_zone')
                ->where('parent_zone_id', $routeId)
                ->orderBy('car_id')
                ->value('car_id');
            if ($carId) {
                return (int) $carId;
            }
        }

        $carId = DB::table('tb_car')->where('inactive', 0)->orderBy('id')->value('id');

        return max(1, (int) ($carId ?? 1));
    }

    /**
     * @return array{factory_id: int, waste_type_id: int}|array{}
     */
    protected function defaultFactoryAndWaste(): array
    {
        $factoryId = (int) (DB::table('tb_factory')->where('inactive', 0)->orderBy('id')->value('id') ?? 0);
        $wasteTypeId = (int) (DB::table('tb_waste_type')->where('inactive', 0)->orderBy('id')->value('id') ?? 0);

        if ($factoryId <= 0 || $wasteTypeId <= 0) {
            return [];
        }

        return [
            'factory_id' => $factoryId,
            'waste_type_id' => $wasteTypeId,
        ];
    }

    /**
     * @return array{factory_id?: int, waste_type_id?: int}
     */
    protected function factoryAndWasteFromRecentTransaction(int $hospitalId): array
    {
        $row = DB::table('tb_transaction')
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->where('factory_id', '>', 0)
            ->where('waste_type_id', '>', 0)
            ->orderByDesc('id')
            ->first(['factory_id', 'waste_type_id']);

        if ($row === null) {
            return [];
        }

        return [
            'factory_id' => (int) $row->factory_id,
            'waste_type_id' => (int) $row->waste_type_id,
        ];
    }

    protected function driverStillActive(int $driverId): bool
    {
        if ($driverId <= 0) {
            return false;
        }

        return DB::table('tb_user')->where('id', $driverId)->where('inactive', 0)->exists();
    }

    protected function normalizeTimeField(mixed $raw, string $fallback): string
    {
        $s = trim((string) ($raw ?? ''));
        if ($s === '' || $s === 'null') {
            return $fallback;
        }

        if (preg_match('/^\d{6}$/', $s)) {
            return $s;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $s, $m)) {
            return sprintf('%02d%02d%02d', (int) $m[1], (int) $m[2], (int) ($m[3] ?? 0));
        }

        return $fallback;
    }

    /**
     * @return list<string>
     */
    protected function summarizeRows(): array
    {
        return DB::table('tb_transaction as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->leftJoin('tb_parent_zone as pz', 'pz.id', '=', DB::raw('COALESCE(t.route_parent_zone_id, h.parent_zone_id)'))
            ->leftJoin('tb_user as u', 'u.id', '=', 't.driver_id')
            ->where('t.ref_no', 'like', self::REF_PREFIX.'%')
            ->orderBy('t.doc_date')
            ->get([
                't.ref_no',
                't.doc_date',
                'h.hospital_name',
                'pz.parent_zone_code as route_code',
                'u.uname as driver_uname',
                'u.full_name as driver_name',
            ])
            ->map(fn ($r) => sprintf(
                '%s · %s · %s · %s · %s (%s)',
                $r->ref_no,
                $r->doc_date,
                $r->hospital_name,
                $r->route_code ?? '—',
                $r->driver_name ?? $r->driver_uname ?? '—',
                $r->driver_uname ?? '—',
            ))
            ->all();
    }
}
