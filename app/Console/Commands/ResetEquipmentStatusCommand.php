<?php

namespace App\Console\Commands;

use App\Services\EquipmentStatusResetService;
use Illuminate\Console\Command;

class ResetEquipmentStatusCommand extends Command
{
    protected $signature = 'equipment:reset-status
                            {--types=* : ประเภทที่ล้าง (tank,scale,printer,inverter,car) — ว่าง = ทั้งหมด}
                            {--execute : ล้างจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--limit=20 : จำนวนตัวอย่างต่อประเภทใน dry-run}';

    protected $description = 'ล้างสถานะ/ตำแหน่งอุปกรณ์หลังทดสอบ — ถัง/เครื่องชั่ง/ปริ๊นเตอร์/อินเวอร์เตอร์/รถ ให้พร้อมใช้งานและไม่ผูกโรงพยาบาล';

    public function handle(EquipmentStatusResetService $service): int
    {
        $types = array_values(array_filter(array_map('strval', (array) $this->option('types'))));
        $execute = (bool) $this->option('execute');
        $limit = max(1, (int) $this->option('limit'));

        $labels = EquipmentStatusResetService::typeLabels();
        $selected = $types === [] ? EquipmentStatusResetService::allTypes() : $types;
        $unknown = array_diff($selected, EquipmentStatusResetService::allTypes());
        if ($unknown !== []) {
            $this->error('ประเภทไม่รู้จัก: '.implode(', ', $unknown));
            $this->line('ใช้ได้: '.implode(', ', EquipmentStatusResetService::allTypes()));

            return self::FAILURE;
        }

        $this->newLine();
        $this->line($execute
            ? '<fg=red>โหมดล้างจริง</> — จะปลดสถานะและยกเลิกการผูกโรงพยาบาล'
            : '<fg=yellow>โหมด DRY RUN</> — แสดงจำนวน/ตัวอย่างเท่านั้น');
        $this->line('ประเภท: '.implode(', ', array_map(fn ($t) => $labels[$t] ?? $t, $selected)));

        $result = $service->previewOrExecute($selected, $execute, $limit);
        $counts = $result['counts'];
        $preview = $result['preview'];
        $applied = $result['applied'];

        $this->newLine();
        $this->table(
            ['ประเภท', 'จำนวนที่กระทบ'],
            collect($selected)->map(fn ($t) => [
                $labels[$t] ?? $t,
                (string) ($counts[$t] ?? 0),
            ])->all()
        );

        foreach ($selected as $type) {
            $rows = $preview[$type] ?? [];
            if ($rows === []) {
                continue;
            }
            $this->newLine();
            $this->line('<info>ตัวอย่าง — '.($labels[$type] ?? $type).'</info>');
            $this->table(
                ['ID', 'รหัส/ชื่อ', 'เหตุผล'],
                collect($rows)->map(fn ($r) => [
                    $r['id'],
                    $r['code'],
                    $r['reason'],
                ])->all()
            );
        }

        if (! $execute) {
            $this->newLine();
            $this->info('ยังไม่มีการแก้ไขข้อมูล (dry-run)');
            $this->line('เมื่อตรวจสอบแล้ว รันคำสั่งเดิมพร้อม <comment>--execute</comment> เพื่อล้างจริง');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->info('ล้างสำเร็จ');
        $this->table(
            ['ประเภท', 'แถวที่อัปเดต (รวมตารางเกี่ยวข้อง)'],
            collect($selected)->map(fn ($t) => [
                $labels[$t] ?? $t,
                (string) ($applied[$t] ?? 0),
            ])->all()
        );
        $this->line('ผลลัพธ์: ถัง/อุปกรณ์จะแสดงเป็น “พร้อมใช้งาน” และไม่ผูกโรงพยาบาล (hospital_id = NULL)');
        $this->line('หมายเหตุ: ไม่ลบประวัติรายการเก็บขนที่ปิดงานแล้ว — ปิดเฉพาะสแกนค้างและน้ำหนักในรายการที่ยังไม่เสร็จ');

        return self::SUCCESS;
    }
}
