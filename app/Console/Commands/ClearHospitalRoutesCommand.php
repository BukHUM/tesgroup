<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Models\Hospital;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearHospitalRoutesCommand extends Command
{
    protected $signature = 'hospitals:clear-routes
                            {--execute : ล้างสายงานจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--limit= : จำกัดจำนวนรายการที่แสดงตัวอย่างใน dry-run}
                            {--include-inactive : รวมโรงพยาบาลที่ inactive=1 (ค่าเริ่มต้นล้างเฉพาะ inactive=0)}';

    protected $description = 'ล้างการผูกสายงาน (parent_zone_id/route) ออกจากโรงพยาบาลทั้งหมด — รัน dry-run ก่อนเสมอจนกว่าจะใส่ --execute';

    public function handle(): int
    {
        if (! SchemaCache::hasTable('tb_hospital')) {
            $this->error('ไม่พบตาราง tb_hospital');

            return self::FAILURE;
        }
        if (! SchemaCache::hasColumn('tb_hospital', 'parent_zone_id')) {
            $this->error('ไม่พบคอลัมน์ parent_zone_id ใน tb_hospital');

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $includeInactive = (bool) $this->option('include-inactive');

        $query = Hospital::query()
            ->select(['id', 'hospital_code', 'hospital_name', 'inactive', 'parent_zone_id'])
            ->whereNotNull('parent_zone_id');

        if (! $includeInactive) {
            $query->where('inactive', 0);
        }

        $count = (clone $query)->count();

        $this->newLine();
        $this->line($dryRun
            ? '<fg=yellow>โหมด DRY RUN</> — แสดงจำนวน/ตัวอย่างเท่านั้น'
            : '<fg=red>โหมดล้างจริง</> — จะตั้ง parent_zone_id = NULL');
        $this->line('เงื่อนไข: '.($includeInactive ? 'รวม inactive' : 'เฉพาะ inactive=0'));
        $this->line('พบรายการที่มีสายงาน: <info>'.$count.'</info> รายการ');

        if ($count === 0) {
            return self::SUCCESS;
        }

        $limit = $this->option('limit');
        $previewLimit = 20;
        if ($limit !== null && $limit !== '') {
            $previewLimit = max(1, (int) $limit);
        }

        $preview = (clone $query)
            ->orderBy('id')
            ->limit($previewLimit)
            ->get();

        $this->newLine();
        $this->table(
            ['ID', 'รหัส', 'ชื่อโรงพยาบาล', 'inactive', 'parent_zone_id'],
            $preview->map(fn ($h) => [
                $h->id,
                $h->hospital_code ?? '—',
                $h->hospital_name,
                (int) $h->inactive,
                (int) $h->parent_zone_id,
            ])->all()
        );

        if ($dryRun) {
            $this->newLine();
            $this->info('ยังไม่มีการแก้ไขข้อมูล (dry-run)');
            $this->line('เมื่อตรวจสอบแล้ว รันคำสั่งเดิมพร้อม <comment>--execute</comment> เพื่อล้างจริง');

            return self::SUCCESS;
        }

        if ($this->input->isInteractive()) {
            if (! $this->confirm('ยืนยันล้างสายงานของโรงพยาบาลทั้งหมดตามเงื่อนไข? (ย้อนกลับไม่ได้)', false)) {
                $this->warn('ยกเลิก');

                return self::SUCCESS;
            }
        }

        $updated = 0;

        DB::transaction(function () use ($includeInactive, &$updated) {
            $q = DB::table('tb_hospital')->whereNotNull('parent_zone_id');
            if (! $includeInactive) {
                $q->where('inactive', 0);
            }
            $updated = $q->update([
                'parent_zone_id' => null,
                'updated_at' => now(),
                'updated_by' => 0,
            ]);
        });

        $this->newLine();
        $this->info("ล้างสำเร็จ {$updated} รายการ");

        return self::SUCCESS;
    }
}

