<?php

namespace App\Console\Commands;

use App\Models\ParentZone;
use App\Services\LegacyUserLevelSyncService;
use App\Services\LegacyUserParentZoneSyncService;
use App\Support\HospitalLegacyRouteMapper;
use App\Support\LegacyUserIdMapper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DiagnoseLegacyUserRoutesCommand extends Command
{
    protected $signature = 'users:diagnose-legacy-routes
                            {--csv= : path CSV tb_user}';

    protected $description = 'วินิจฉัยว่าทำไมซิงค์สายงานจาก legacy ไม่เจอหลักฐาน (staging/local)';

    public function handle(
        LegacyUserLevelSyncService $levelSync,
        LegacyUserParentZoneSyncService $routeSync,
    ): int {
        $csvPath = $this->resolveCsvPath($levelSync);
        $routeIds = ParentZone::query()->routes()->active()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $routeIdSet = array_fill_keys($routeIds, true);

        $this->info('=== สายงานในระบบ ===');
        $this->line('สาย active: '.count($routeIds).' รายการ');

        $this->newLine();
        $this->info('=== โรงพยาบาล ===');
        if (Schema::hasTable('tb_hospital')) {
            $hospitals = (int) DB::table('tb_hospital')->where('inactive', 0)->count();
            $withZone = (int) DB::table('tb_hospital')->where('inactive', 0)->whereNotNull('zone_id')->where('zone_id', '!=', '')->count();
            $withRouteParent = (int) DB::table('tb_hospital')
                ->where('inactive', 0)
                ->whereIn('parent_zone_id', $routeIds)
                ->count();
            $this->line("โรง active: {$hospitals}");
            $this->line("มี zone_id: {$withZone}");
            $this->line("parent_zone_id ชี้สายที่รู้จัก: {$withRouteParent}");
            if ($withZone > 0 && $withRouteParent < $withZone) {
                $this->warn('แนะนำ: php artisan hospitals:sync-legacy-routes --execute');
            }
        }

        $this->newLine();
        $this->info('=== Transaction / Worker ===');
        if (Schema::hasTable('tb_transaction')) {
            $txTotal = (int) DB::table('tb_transaction')->count();
            $txDriver = (int) DB::table('tb_transaction')->where('driver_id', '>', 0)->count();
            $txRouteCol = Schema::hasColumn('tb_transaction', 'route_parent_zone_id');
            $txWithRoute = $txRouteCol
                ? (int) DB::table('tb_transaction')->whereIn('route_parent_zone_id', $routeIds)->count()
                : 0;
            $this->line("tb_transaction: {$txTotal} แถว, มี driver_id: {$txDriver}");
            if ($txRouteCol) {
                $this->line("มี route_parent_zone_id ตรงสายในระบบ: {$txWithRoute}");
            }
        }

        if (Schema::hasTable('tb_transaction_worker')) {
            $workerRows = (int) DB::table('tb_transaction_worker')->where('inactive', 0)->count();
            $this->line("tb_transaction_worker (inactive=0): {$workerRows}");
            if ($workerRows === 0) {
                $this->warn('junction ว่าง — รัน: php artisan transactions:backfill-workers --execute');
            } elseif (Schema::hasTable('tb_transaction') && $txDriver > $workerRows) {
                $this->warn('หัวรายการมี driver มากกว่า junction — รัน backfill-workers');
            }
        }

        $this->newLine();
        $this->info('=== แมป user id ===');
        $mapper = new LegacyUserIdMapper;
        $mapper->warm($csvPath);
        $stats = $mapper->stats();
        $this->line('user ใน DB: '.$stats['db_users']);
        $this->line('แมป legacy csv id → user ปัจจุบัน: '.$stats['mapped_legacy_ids']);
        if ($csvPath !== null) {
            $this->line("CSV: {$csvPath}");
        }

        $this->newLine();
        $this->info('=== ผลซิงค์สายงาน (dry-run) ===');
        $plan = $routeSync->buildPlan(csvPath: $csvPath);
        $this->table(
            ['สถานะ', 'จำนวน'],
            [
                ['สแกน user เป้าหมาย', $plan['users_scanned']],
                ['จะอัปเดต', count($plan['planned'])],
                ['ข้าม (ตรงแล้ว)', $plan['skipped_same']],
                ['ข้าม (ไม่พบหลักฐาน)', $plan['skipped_no_evidence']],
            ],
        );

        if (($plan['skipped_no_evidence'] ?? 0) > 0 && Schema::hasTable('tb_transaction')) {
            $sampleResolvable = $this->countResolvableTransactionSamples($routeIdSet);
            $this->newLine();
            $this->line("ตัวอย่างรายการ transaction ที่ resolve สายได้: {$sampleResolvable['resolvable']} / {$sampleResolvable['sampled']}");
            if ($sampleResolvable['resolvable'] === 0 && $sampleResolvable['sampled'] > 0) {
                $this->warn('transaction มีแต่ resolve สายไม่ได้ — รัน hospitals:sync-legacy-routes ก่อน');
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<int, true>  $routeIdSet
     * @return array{sampled: int, resolvable: int}
     */
    private function countResolvableTransactionSamples(array $routeIdSet): array
    {
        if (! Schema::hasTable('tb_transaction')) {
            return ['sampled' => 0, 'resolvable' => 0];
        }

        $hasRouteCol = Schema::hasColumn('tb_transaction', 'route_parent_zone_id');
        $cols = ['id', 'hospital_id'];
        if ($hasRouteCol) {
            $cols[] = 'route_parent_zone_id';
        }

        $sampled = 0;
        $resolvable = 0;
        foreach (DB::table('tb_transaction')->select($cols)->orderByDesc('id')->limit(500)->cursor() as $row) {
            $sampled++;
            $routeId = null;
            if ($hasRouteCol) {
                $direct = (int) ($row->route_parent_zone_id ?? 0);
                if ($direct > 0 && isset($routeIdSet[$direct])) {
                    $routeId = $direct;
                }
            }
            if ($routeId === null && Schema::hasTable('tb_hospital')) {
                $hospital = DB::table('tb_hospital')->select('parent_zone_id', 'zone_id')->where('id', (int) $row->hospital_id)->first();
                if ($hospital !== null) {
                    $pz = (int) ($hospital->parent_zone_id ?? 0);
                    if ($pz > 0 && isset($routeIdSet[$pz])) {
                        $routeId = $pz;
                    } else {
                        $mapped = HospitalLegacyRouteMapper::routeIdForZoneId($hospital->zone_id ?? null);
                        if ($mapped !== null && isset($routeIdSet[$mapped])) {
                            $routeId = $mapped;
                        }
                    }
                }
            }
            if ($routeId !== null) {
                $resolvable++;
            }
        }

        return ['sampled' => $sampled, 'resolvable' => $resolvable];
    }

    private function resolveCsvPath(LegacyUserLevelSyncService $service): ?string
    {
        $custom = trim((string) $this->option('csv'));
        if ($custom !== '') {
            $path = str_starts_with($custom, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:/', $custom)
                ? $custom
                : base_path($custom);

            return is_file($path) ? $path : null;
        }

        return $service->findLatestUserCsv(base_path('data-log'));
    }
}
