<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Services\LegacyUserLevelSyncService;
use Illuminate\Console\Command;

class SyncLegacyUserLevelsCommand extends Command
{
    protected $signature = 'users:sync-legacy-levels
                            {--execute : อัปเดต tb_user.user_level และ tb_user_department จริง (ค่าเริ่มต้นคือ dry-run)}
                            {--csv= : path CSV tb_user (default: data-log/tb_user_*.csv ล่าสุด)}
                            {--user-id= : จำกัด user id จาก CSV}
                            {--force : อัปเดตแม้ค่าใน DB ตรงกับ CSV แล้ว}';

    protected $description = 'ซิงค์แผนก (user_level) จาก CSV legacy เข้ากับ tb_user + tb_user_department ของระบบใหม่';

    public function handle(LegacyUserLevelSyncService $service): int
    {
        if (! SchemaCache::hasTable('tb_user') || ! SchemaCache::hasColumn('tb_user', 'user_level')) {
            $this->error('ไม่พบคอลัมน์ tb_user.user_level');

            return self::FAILURE;
        }

        $csvPath = $this->resolveCsvPath($service);
        if ($csvPath === null) {
            $this->error('ไม่พบไฟล์ CSV — ระบุ --csv= หรือวางไฟล์ที่ data-log/tb_user_*.csv');

            return self::FAILURE;
        }

        try {
            $csvRows = $service->readRowsFromCsv($csvPath);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $onlyUserId = $this->option('user-id') !== null
            ? (int) $this->option('user-id')
            : null;

        $plan = $service->buildPlan(
            $csvRows,
            onlyChanged: ! $this->option('force'),
            onlyUserId: $onlyUserId,
        );

        $execute = (bool) $this->option('execute');

        $this->line("CSV: {$csvPath}");
        $this->line('แถวใน CSV: '.count($csvRows));
        $this->line('แผนกที่รองรับ: '.implode(', ', array_keys(LegacyUserLevelSyncService::KNOWN_DEPARTMENTS)));

        $activeDeps = $service->activeDepartmentIds();
        if ($activeDeps !== []) {
            $this->line('แผนก active ใน DB: '.implode(', ', array_keys($activeDeps)));
        }

        $this->newLine();
        $this->table(
            ['สถานะ', 'จำนวน'],
            [
                ['จะอัปเดต', count($plan['planned'])],
                ['ข้าม (ตรงกับ DB แล้ว)', $plan['skipped_same']],
                ['ข้าม (user_level ว่างใน CSV)', $plan['skipped_empty']],
                ['ข้าม (ไม่มีแผนกใน DB)', $plan['skipped_unknown_dep']],
                ['ไม่พบ user ใน DB', $plan['not_found']],
            ],
        );

        if ($plan['planned'] !== []) {
            $preview = array_slice($plan['planned'], 0, 15);
            $this->newLine();
            $this->info('ตัวอย่างรายการที่จะอัปเดต (สูงสุด 15 แถว):');
            $this->table(
                ['user_id', 'uname', 'ชื่อ', 'จาก', 'เป็น', 'แผนกเดิม (pivot)'],
                array_map(fn (array $row) => [
                    $row['user_id'],
                    $row['uname'],
                    $row['full_name'],
                    $row['from_level'] ?? '—',
                    $row['to_level'],
                    implode(', ', $row['from_departments'] ?? []) ?: '—',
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

        if (! $this->confirm('ยืนยันอัปเดต '.count($plan['planned']).' รายการ?', true)) {
            $this->warn('ยกเลิก');

            return self::SUCCESS;
        }

        $applied = $service->applyPlan($plan['planned']);
        $this->info("อัปเดตแผนกเรียบร้อย {$applied} รายการ");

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
