<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Services\UserAddDepartmentService;
use Illuminate\Console\Command;

class AddUserDepartmentCommand extends Command
{
    protected $signature = 'users:add-department
                            {--execute : บันทึกจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--department=501 : รหัสแผนก/ตำแหน่งที่จะเพิ่ม}
                            {--code-prefix=TESD : จับคู่ user_code หรือ uname ที่ขึ้นต้นด้วยค่านี้}
                            {--user-code= : จำกัดรหัสพนักงานรายเดียว (เช่น TESD457)}
                            {--include-inactive : รวมบัญชีที่ถูกระงับ}';

    protected $description = 'เพิ่มแผนก/ตำแหน่งให้พนักงาน (ไม่ลบตำแหน่งเดิม) — ค่าเริ่มต้นเพิ่ม 501 ให้รหัส TESD*';

    public function handle(UserAddDepartmentService $service): int
    {
        if (! SchemaCache::hasTable('tb_user') || ! SchemaCache::hasTable('tb_user_department')) {
            $this->error('ไม่พบตาราง tb_user หรือ tb_user_department');

            return self::FAILURE;
        }

        $departmentId = (string) $this->option('department');
        $codePrefix = $this->option('user-code') ? null : (string) $this->option('code-prefix');
        $exactUserCode = $this->option('user-code') !== null && $this->option('user-code') !== ''
            ? (string) $this->option('user-code')
            : null;

        try {
            $plan = $service->buildPlan(
                $departmentId,
                $codePrefix,
                $exactUserCode,
                (bool) $this->option('include-inactive'),
            );
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $execute = (bool) $this->option('execute');

        $this->line('แผนกที่จะเพิ่ม: '.$departmentId);
        if ($exactUserCode !== null) {
            $this->line('จำกัดรหัส: '.$exactUserCode);
        } else {
            $this->line('เงื่อนไขรหัส: '.$codePrefix.'* (user_code หรือ uname)');
        }
        $this->line('โหมด: '.($execute ? 'บันทึกจริง' : 'dry-run'));
        $this->newLine();

        $this->table(
            ['สถานะ', 'จำนวน'],
            [
                ['จะเพิ่มตำแหน่ง', count($plan['planned'])],
                ['ข้าม (มีตำแหน่งนี้แล้ว)', $plan['skipped_already_has']],
            ],
        );

        if ($plan['planned'] !== []) {
            $this->newLine();
            $this->info('ตัวอย่างรายการที่จะอัปเดต (สูงสุด 20 แถว):');
            $this->table(
                ['user_id', 'uname', 'user_code', 'ชื่อ', 'เดิม', 'หลังเพิ่ม'],
                collect($plan['planned'])
                    ->take(20)
                    ->map(fn (array $row) => [
                        $row['user_id'],
                        $row['uname'],
                        $row['user_code'] !== '' ? $row['user_code'] : '—',
                        $row['full_name'],
                        implode(', ', $row['current_departments']),
                        implode(', ', $row['to_departments']),
                    ])
                    ->all(),
            );
        }

        if (! $execute) {
            $this->newLine();
            $this->comment('ยังไม่ได้บันทึก — รันเพิ่ม --execute เพื่ออัปเดตจริง');

            return self::SUCCESS;
        }

        if ($plan['planned'] === []) {
            $this->warn('ไม่มีรายการที่ต้องอัปเดต');

            return self::SUCCESS;
        }

        $applied = $service->applyPlan($plan['planned']);
        $this->info("อัปเดตแล้ว {$applied} รายการ");

        return self::SUCCESS;
    }
}
