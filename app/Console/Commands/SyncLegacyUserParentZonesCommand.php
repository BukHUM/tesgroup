<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Services\LegacyUserLevelSyncService;
use App\Services\LegacyUserParentZoneSyncService;
use Illuminate\Console\Command;

class SyncLegacyUserParentZonesCommand extends Command
{
    protected $signature = 'users:sync-legacy-routes
                            {--execute : บันทึก tb_user_parent_zone จริง (ค่าเริ่มต้นคือ dry-run)}
                            {--csv= : path CSV tb_user สำหรับแมป legacy user id → user ปัจจุบัน}
                            {--user-id= : จำกัด user id}
                            {--only-missing : เติมเฉพาะคนที่ยังไม่มีสาย หรือเพิ่มสายที่ขาด (ไม่ลบของเดิม)}
                            {--force : อัปเดตแม้สายงานตรงกับที่คำนวณได้แล้ว}
                            {--include-inactive : รวม user inactive}';

    protected $description = 'อนุมานสายงานพนักงานจากประวัติ transaction/สัญญา โรงพยาบาล → tb_user_parent_zone';

    public function handle(
        LegacyUserParentZoneSyncService $service,
        LegacyUserLevelSyncService $levelSync,
    ): int {
        if (! SchemaCache::hasTable('tb_user_parent_zone')) {
            $this->error('ไม่พบตาราง tb_user_parent_zone');

            return self::FAILURE;
        }

        if (! SchemaCache::hasTable('tb_parent_zone')) {
            $this->error('ไม่พบตาราง tb_parent_zone');

            return self::FAILURE;
        }

        $onlyUserId = $this->option('user-id') !== null
            ? (int) $this->option('user-id')
            : null;

        $csvPath = $this->resolveCsvPath($levelSync);

        $plan = $service->buildPlan(
            onlyMissing: (bool) $this->option('only-missing'),
            onlyChanged: ! $this->option('force'),
            onlyUserId: $onlyUserId,
            includeInactive: (bool) $this->option('include-inactive'),
            csvPath: $csvPath,
        );

        $execute = (bool) $this->option('execute');

        $this->line('แผนกเป้าหมาย: '.implode(', ', LegacyUserParentZoneSyncService::TARGET_DEPARTMENTS));
        $this->line('แหล่งข้อมูล: tb_transaction(_worker), tb_hospital_contract(_worker), tb_factory_visit');
        if ($csvPath !== null) {
            $this->line("CSV แมป user id: {$csvPath}");
        }
        $mapper = $plan['mapper_stats'] ?? ['mapped_legacy_ids' => 0, 'db_users' => 0];
        $this->line('แมป legacy id → user ปัจจุบัน: '.$mapper['mapped_legacy_ids'].' รายการ (user ใน DB '.$mapper['db_users'].')');
        $this->newLine();

        $this->table(
            ['สถานะ', 'จำนวน'],
            [
                ['สแกน user ในแผนกเป้าหมาย', $plan['users_scanned']],
                ['จะอัปเดต', count($plan['planned'])],
                ['ข้าม (ตรงกับ DB แล้ว)', $plan['skipped_same']],
                ['ข้าม (ไม่พบหลักฐานสายงาน)', $plan['skipped_no_evidence']],
            ],
        );

        if ($plan['planned'] !== []) {
            $preview = array_slice($plan['planned'], 0, 15);
            $this->newLine();
            $this->info('ตัวอย่างรายการที่จะอัปเดต (สูงสุด 15 แถว):');
            $this->table(
                ['user_id', 'uname', 'แผนก', 'สายเดิม', 'สายใหม่', 'หลักฐาน'],
                array_map(fn (array $row) => [
                    $row['user_id'],
                    $row['uname'],
                    implode(', ', $row['departments'] ?? []),
                    implode(', ', $row['from_routes'] ?? []) ?: '—',
                    implode(', ', $row['to_routes'] ?? []),
                    implode('; ', $row['evidence'] ?? []),
                ], $preview),
            );

            if (count($plan['planned']) > 15) {
                $this->line('... และอีก '.(count($plan['planned']) - 15).' รายการ');
            }
        }

        if (! $execute) {
            $this->newLine();
            $this->warn('โหมด dry-run — ยังไม่ได้แก้ DB');
            $this->line('รันซ้ำพร้อม --execute เพื่อบันทึกจริง');

            return self::SUCCESS;
        }

        if ($plan['planned'] === []) {
            $this->info('ไม่มีรายการที่ต้องอัปเดต');

            return self::SUCCESS;
        }

        if (! $this->option('no-interaction') && ! $this->confirm('ยืนยันอัปเดตสายงาน '.count($plan['planned']).' รายการ?', true)) {
            $this->warn('ยกเลิก');

            return self::SUCCESS;
        }

        $stats = $service->applyPlan($plan['planned'], onlyMissing: (bool) $this->option('only-missing'));
        $this->info("อัปเดตสายงานเรียบร้อย {$stats['users']} คน ({$stats['links']} ลิงก์)");

        return self::SUCCESS;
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
