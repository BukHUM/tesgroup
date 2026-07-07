<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Services\LegacyCarParentZoneSyncService;
use Illuminate\Console\Command;

class SyncLegacyCarParentZonesCommand extends Command
{
    protected $signature = 'cars:sync-legacy-routes
                            {--execute : บันทึก tb_car_parent_zone จริง (ค่าเริ่มต้นคือ dry-run)}
                            {--car-id= : จำกัด car id}
                            {--only-missing : เติมเฉพาะรถที่ยังไม่มีสาย หรือเพิ่มสายที่ขาด (ไม่ลบของเดิม)}
                            {--force : อัปเดตแม้สายงานตรงกับที่คำนวณได้แล้ว}
                            {--include-inactive : รวมรถ inactive}
                            {--max-routes=1 : จำนวนสายสูงสุดต่อคัน (ค่าเริ่มต้น 1 = สายหลัก)}';

    protected $description = 'อนุมานสายงานรถจากประวัติ transaction/สัญญา/แผนขนส่ง → tb_car_parent_zone';

    public function handle(LegacyCarParentZoneSyncService $service): int
    {
        if (! SchemaCache::hasTable('tb_car_parent_zone')) {
            $this->error('ไม่พบตาราง tb_car_parent_zone');

            return self::FAILURE;
        }

        if (! SchemaCache::hasTable('tb_parent_zone')) {
            $this->error('ไม่พบตาราง tb_parent_zone');

            return self::FAILURE;
        }

        $onlyCarId = $this->option('car-id') !== null
            ? (int) $this->option('car-id')
            : null;

        $maxRoutes = max(1, (int) $this->option('max-routes'));

        $plan = $service->buildPlan(
            onlyMissing: (bool) $this->option('only-missing'),
            onlyChanged: ! $this->option('force'),
            onlyCarId: $onlyCarId,
            includeInactive: (bool) $this->option('include-inactive'),
            maxRoutes: $maxRoutes,
        );

        $execute = (bool) $this->option('execute');

        $this->line('แหล่งข้อมูล: tb_transaction/tb_transection, tb_hospital_contract, tb_plan_transport, tb_factory_visit');
        $this->line("สายสูงสุดต่อคัน: {$maxRoutes}");
        $this->newLine();

        $this->table(
            ['สถานะ', 'จำนวน'],
            [
                ['สแกนรถ', $plan['cars_scanned']],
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
                ['car_id', 'car_no', 'สายเดิม', 'สายใหม่', 'หลักฐาน'],
                array_map(fn (array $row) => [
                    $row['car_id'],
                    $row['car_no'],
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

        if (! $this->option('no-interaction') && ! $this->confirm('ยืนยันอัปเดตสายงานรถ '.count($plan['planned']).' คัน?', true)) {
            $this->warn('ยกเลิก');

            return self::SUCCESS;
        }

        $stats = $service->applyPlan($plan['planned'], onlyMissing: (bool) $this->option('only-missing'));
        $this->info("อัปเดตสายงานรถเรียบร้อย {$stats['cars']} คัน ({$stats['links']} ลิงก์)");

        return self::SUCCESS;
    }
}
