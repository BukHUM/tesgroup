<?php

namespace App\Console\Commands;

use App\Services\TankBulkCreateService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CreateTanksBulkCommand extends Command
{
    protected $signature = 'tanks:create-bulk
                            {--count= : จำนวนถังที่จะสร้าง}
                            {--route= : รหัสสายงาน (parent_zone_id) — ไม่บังคับ}
                            {--hospital= : รหัสโรงพยาบาล — ไม่บังคับ (ต้องเลือกสายงานก่อน)}
                            {--execute : สร้างจริง (ค่าเริ่มต้นคือ dry-run)}';

    protected $description = 'สร้างถังขยะหลายรายการพร้อมรหัสอัตโนมัติ (BIN-YYMMDDxxxx)';

    public function handle(TankBulkCreateService $service): int
    {
        $count = $this->option('count');
        if ($count === null || $count === '' || (int) $count < 1) {
            $this->error('ต้องระบุ --count อย่างน้อย 1');

            return self::FAILURE;
        }

        $count = min(500, max(1, (int) $count));
        $routeId = $this->filledRouteId();
        $hospitalId = $this->filledHospitalId();
        $execute = (bool) $this->option('execute');

        try {
            $result = $service->run($count, $routeId, $hospitalId, $execute, null);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $this->printResult($result, $execute);

        return self::SUCCESS;
    }

  /**
     * @param  array<string, mixed>  $result
     */
    private function printResult(array $result, bool $execute): void
    {
        $mode = $execute ? 'สร้างจริง' : 'Dry run';
        $this->info($mode.' — ถังขยะ '.(int) $result['count'].' รายการ');
        $this->line('รหัสถัดไป (ตัวอย่าง): '.($result['next_code_sample'] ?? '—'));
        $this->line('สีถังเริ่มต้น: '.($result['default_color'] ?? '—'));

        if (! empty($result['route_label'])) {
            $this->line('สายงาน: '.$result['route_label']);
        } else {
            $this->line('สายงาน: ไม่ระบุ');
        }

        if (! empty($result['hospital_name'])) {
            $this->line('โรงพยาบาล: '.$result['hospital_name']);
        } else {
            $this->line('โรงพยาบาล: ไม่ระบุ');
        }

        if ($execute) {
            $codes = $result['created_codes'] ?? [];
            $this->newLine();
            $this->info('สร้างเรียบร้อย '.count($codes).' ถัง');
            foreach (array_slice($codes, 0, 20) as $code) {
                $this->line('  - '.$code);
            }
            if (count($codes) > 20) {
                $this->line('  ... และอีก '.(count($codes) - 20).' รายการ');
            }
        } else {
            $this->newLine();
            $this->comment('ยังไม่มีการสร้าง — ใส่ --execute เพื่อบันทึกจริง');
        }
    }

    private function filledRouteId(): ?int
    {
        $value = $this->option('route');

        return ($value !== null && $value !== '' && (int) $value > 0) ? (int) $value : null;
    }

    private function filledHospitalId(): ?int
    {
        $value = $this->option('hospital');

        return ($value !== null && $value !== '' && (int) $value > 0) ? (int) $value : null;
    }
}
