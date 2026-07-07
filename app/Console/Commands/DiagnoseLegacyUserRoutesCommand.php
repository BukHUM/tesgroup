<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Models\ParentZone;
use App\Services\LegacyUserLevelSyncService;
use App\Services\LegacyUserParentZoneSyncService;
use App\Support\HospitalLegacyRouteMapper;
use App\Support\LegacyUserIdMapper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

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
        if (SchemaCache::hasTable('tb_hospital')) {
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
        if (SchemaCache::hasTable('tb_transaction')) {
            $txTotal = (int) DB::table('tb_transaction')->count();
            $txDriver = (int) DB::table('tb_transaction')->where('driver_id', '>', 0)->count();
            $txRouteCol = SchemaCache::hasColumn('tb_transaction', 'route_parent_zone_id');
            $txWithRoute = $txRouteCol
                ? (int) DB::table('tb_transaction')->whereIn('route_parent_zone_id', $routeIds)->count()
                : 0;
            $this->line("tb_transaction: {$txTotal} แถว, มี driver_id: {$txDriver}");
            if ($txRouteCol) {
                $this->line("มี route_parent_zone_id ตรงสายในระบบ: {$txWithRoute}");
            }
        }

        if (SchemaCache::hasTable('tb_transaction_worker')) {
            $workerRows = (int) DB::table('tb_transaction_worker')->where('inactive', 0)->count();
            $this->line("tb_transaction_worker (inactive=0): {$workerRows}");
            if ($workerRows === 0) {
                $this->warn('junction ว่าง — รัน: php artisan transactions:backfill-workers --execute');
            } elseif (SchemaCache::hasTable('tb_transaction') && $txDriver > $workerRows) {
                $this->warn('หัวรายการมี driver มากกว่า junction — รัน backfill-workers');
            }
        }

        $this->newLine();
        $this->info('=== สัญญาโรงพยาบาล ===');
        if (SchemaCache::hasTable('tb_hospital_contract')) {
            $contracts = (int) DB::table('tb_hospital_contract')->count();
            $withDriver = SchemaCache::hasColumn('tb_hospital_contract', 'driver_id')
                ? (int) DB::table('tb_hospital_contract')->where('driver_id', '>', 0)->count()
                : 0;
            $contractWorkers = SchemaCache::hasTable('tb_hospital_contract_worker')
                ? (int) DB::table('tb_hospital_contract_worker')->count()
                : 0;
            $this->line("สัญญา: {$contracts}, มี driver_id: {$withDriver}, worker links: {$contractWorkers}");
        } else {
            $this->line('ไม่พบ tb_hospital_contract');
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

        if (($plan['skipped_no_evidence'] ?? 0) > 0 && SchemaCache::hasTable('tb_transaction')) {
            $sampleResolvable = $this->countResolvableTransactionSamples($routeIdSet);
            $this->newLine();
            $this->line("ตัวอย่างรายการ transaction ที่ resolve สายได้: {$sampleResolvable['resolvable']} / {$sampleResolvable['sampled']}");
            if ($sampleResolvable['resolvable'] === 0 && $sampleResolvable['sampled'] > 0) {
                $this->warn('transaction มีแต่ resolve สายไม่ได้ — รัน hospitals:sync-legacy-routes ก่อน');
            }

            $overlap = $this->analyzePersonnelOverlap($mapper, $plan['users_scanned'] ?? 0);
            $this->newLine();
            $this->info('=== วิเคราะห์พนักงานใน transaction ===');
            $this->table(
                ['รายการ', 'จำนวน'],
                [
                    ['user_id ดิบใน transaction/worker (ไม่ซ้ำ)', $overlap['raw_personnel_ids']],
                    ['แมปเป็นผู้ใช้ในระบบได้', $overlap['resolved_personnel_ids']],
                    ['แมปไม่ได้ (orphan)', $overlap['unresolved_personnel_ids']],
                    ['เป็นพนักงานเป้าหมายที่ปรากฏในงาน', $overlap['target_users_with_tx']],
                    ['พนักงานเป้าหมายที่ไม่เคยอยู่ในงานเลย', $overlap['target_users_without_tx']],
                ],
            );

            if ($overlap['target_users_without_tx'] > 0) {
                $this->newLine();
                $this->warn('สาเหตุหลัก: พนักงานส่วนใหญ่ไม่ได้อยู่ใน transaction บน staging (ข้อมูลงานไม่ครบ)');
                $this->line('ทางเลือก:');
                $this->line('  1) นำเข้าประวัติ transaction จาก production/local');
                $this->line('  2) export สายจากเครื่องที่มีข้อมูลครบ → import บน staging:');
                $this->line('     php artisan users:export-work-routes --output=storage/user-work-routes.json');
                $this->line('     php artisan users:import-work-routes storage/user-work-routes.json --execute');
            }

            if ($overlap['unresolved_samples'] !== []) {
                $this->line('ตัวอย่าง user_id ใน transaction ที่แมปไม่ได้: '.implode(', ', $overlap['unresolved_samples']));
            }
        }

        return self::SUCCESS;
    }

    /**
     * @return array{
     *   raw_personnel_ids: int,
     *   resolved_personnel_ids: int,
     *   unresolved_personnel_ids: int,
     *   target_users_with_tx: int,
     *   target_users_without_tx: int,
     *   unresolved_samples: list<int>
     * }
     */
    private function analyzePersonnelOverlap(LegacyUserIdMapper $mapper, int $targetUserCount): array
    {
        $rawIds = [];

        if (SchemaCache::hasTable('tb_transaction') && SchemaCache::hasColumn('tb_transaction', 'driver_id')) {
            foreach (DB::table('tb_transaction')->where('driver_id', '>', 0)->distinct()->pluck('driver_id') as $id) {
                $rawIds[(int) $id] = true;
            }
        }

        if (SchemaCache::hasTable('tb_transaction_worker')) {
            foreach (DB::table('tb_transaction_worker')->where('inactive', 0)->distinct()->pluck('user_id') as $id) {
                $rawIds[(int) $id] = true;
            }
        }

        $resolvedTarget = [];
        $unresolved = [];
        foreach (array_keys($rawIds) as $rawId) {
            $current = $mapper->resolve((int) $rawId);
            if ($current === null) {
                $unresolved[] = (int) $rawId;

                continue;
            }

            $resolvedTarget[$current] = true;
        }

        $targetIds = $this->targetDepartmentUserIds();
        $targetWithTx = 0;
        foreach ($targetIds as $targetId) {
            if (isset($resolvedTarget[$targetId])) {
                $targetWithTx++;
            }
        }

        sort($unresolved);

        return [
            'raw_personnel_ids' => count($rawIds),
            'resolved_personnel_ids' => count($resolvedTarget),
            'unresolved_personnel_ids' => count($unresolved),
            'target_users_with_tx' => $targetWithTx,
            'target_users_without_tx' => max(0, $targetUserCount - $targetWithTx),
            'unresolved_samples' => array_slice($unresolved, 0, 10),
        ];
    }

    /**
     * @return list<int>
     */
    private function targetDepartmentUserIds(): array
    {
        if (! SchemaCache::hasTable('tb_user')) {
            return [];
        }

        $departments = LegacyUserParentZoneSyncService::TARGET_DEPARTMENTS;

        return DB::table('tb_user as u')
            ->where('u.inactive', 0)
            ->where(function ($q) use ($departments) {
                $q->whereIn('u.user_level', $departments);
                if (SchemaCache::hasTable('tb_user_department')) {
                    $q->orWhereIn('u.id', function ($sub) use ($departments) {
                        $sub->select('user_id')
                            ->from('tb_user_department')
                            ->whereIn('dep_id', $departments);
                    });
                }
            })
            ->pluck('u.id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, true>  $routeIdSet
     * @return array{sampled: int, resolvable: int}
     */
    private function countResolvableTransactionSamples(array $routeIdSet): array
    {
        if (! SchemaCache::hasTable('tb_transaction')) {
            return ['sampled' => 0, 'resolvable' => 0];
        }

        $hasRouteCol = SchemaCache::hasColumn('tb_transaction', 'route_parent_zone_id');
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
            if ($routeId === null && SchemaCache::hasTable('tb_hospital')) {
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
