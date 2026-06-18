<?php

namespace App\Console\Commands;

use App\Services\UserWorkRouteTransferService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ImportUserWorkRoutesCommand extends Command
{
    protected $signature = 'users:import-work-routes
                            {file : ไฟล์ JSON จาก users:export-work-routes}
                            {--execute : บันทึกจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--force : อัปเดตแม้สายตรงกับไฟล์แล้ว}';

    protected $description = 'นำเข้าสายงานพนักงานจาก JSON โดยจับคู่ user_code (ใช้บน staging เมื่อ transaction ไม่ครบ)';

    public function handle(UserWorkRouteTransferService $service): int
    {
        if (! Schema::hasTable('tb_user_parent_zone')) {
            $this->error('ไม่พบตาราง tb_user_parent_zone');

            return self::FAILURE;
        }

        $path = (string) $this->argument('file');
        if (! is_file($path)) {
            $alt = base_path($path);
            if (is_file($alt)) {
                $path = $alt;
            } else {
                $this->error("ไม่พบไฟล์: {$path}");

                return self::FAILURE;
            }
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            $this->error('อ่านไฟล์ไม่ได้');

            return self::FAILURE;
        }

        $payload = json_decode($raw, true);
        if (! is_array($payload)) {
            $this->error('รูปแบบ JSON ไม่ถูกต้อง');

            return self::FAILURE;
        }

        $plan = $service->buildImportPlan($payload, onlyChanged: ! $this->option('force'));
        $execute = (bool) $this->option('execute');

        $this->line('ไฟล์: '.$path);
        $this->line('ส่งออกเมื่อ: '.(string) ($payload['exported_at'] ?? '—'));
        $this->line('รายการในไฟล์: '.count($payload['users'] ?? []).' คน');
        $this->newLine();

        $this->table(
            ['สถานะ', 'จำนวน'],
            [
                ['จะอัปเดต', count($plan['planned'])],
                ['ข้าม (ตรงกับ DB แล้ว)', $plan['skipped_same']],
                ['ข้าม (ไม่มีสายในไฟล์)', $plan['skipped_no_routes']],
                ['ไม่พบ user_code ใน DB', $plan['not_found']],
            ],
        );

        if ($plan['planned'] !== []) {
            $preview = array_slice($plan['planned'], 0, 15);
            $this->newLine();
            $this->info('ตัวอย่าง (สูงสุด 15):');
            $this->table(
                ['user_code', 'uname', 'สายเดิม', 'สายใหม่'],
                array_map(fn (array $row) => [
                    $row['user_code'],
                    $row['uname'],
                    implode(', ', $row['from_routes'] ?? []) ?: '—',
                    implode(', ', $row['to_routes'] ?? []),
                ], $preview),
            );
        }

        if (! $execute) {
            $this->newLine();
            $this->warn('โหมด dry-run — ยังไม่ได้แก้ DB');
            $this->line('รันซ้ำพร้อม --execute');

            return self::SUCCESS;
        }

        if ($plan['planned'] === []) {
            $this->info('ไม่มีรายการที่ต้องอัปเดต');

            return self::SUCCESS;
        }

        $stats = $service->applyImportPlan($plan['planned']);
        $this->info("นำเข้าสายงานเรียบร้อย {$stats['users']} คน ({$stats['links']} ลิงก์)");

        return self::SUCCESS;
    }
}
