<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Models\Factory;
use App\Models\ParentZone;
use App\Services\HospitalRegionAssignerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AssignFactoryRegionsCommand extends Command
{
    protected $signature = 'factories:assign-regions
                            {--execute : บันทึกภูมิภาคจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--no-only-missing : รวมโรงที่มี parent_zone_id อยู่แล้ว (ต้องใช้ร่วม --overwrite-region)}
                            {--overwrite-region : ทับภูมิภาคเดิมเมื่อผูกที่ระดับภาคโดยตรง (ไม่ทับสายงาน)}
                            {--source=both : แหล่งข้อมูล text|coords|both}
                            {--no-geocode : ไม่ reverse geocode จากพิกัด (ใช้แค่ข้อความ)}
                            {--limit= : จำกัดจำนวนที่ประมวลผล}
                            {--preview=30 : จำนวนตัวอย่างในตาราง dry-run}
                            {--include-inactive : รวมโรงที่ inactive=1}
                            {--sleep=1100 : หน่วง ms ระหว่าง reverse geocode (Nominatim)}
                            {--max-geocode=500 : จำกัดจำนวน reverse geocode ต่อรอบ}';

    protected $description = 'ระบุภูมิภาคให้โรงกำจัดมูลฝอยอัตโนมัติจากจังหวัดในข้อความหรือพิกัด — รัน dry-run ก่อนเสมอ';

    public function handle(HospitalRegionAssignerService $assigner): int
    {
        if (! SchemaCache::hasTable('tb_factory') || ! SchemaCache::hasColumn('tb_factory', 'parent_zone_id')) {
            $this->error('ไม่พบตาราง/คอลัมน์ parent_zone_id');

            return self::FAILURE;
        }

        $regionsByCode = ParentZone::query()
            ->regions()
            ->active()
            ->whereIn('parent_zone_code', ParentZone::STANDARD_REGION_CODES)
            ->get()
            ->keyBy('parent_zone_code');

        if ($regionsByCode->isEmpty()) {
            $this->error('ไม่พบภูมิภาคมาตรฐานในระบบ — รัน ParentZoneSeeder');

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $onlyMissing = ! $this->option('no-only-missing');
        $overwriteRegion = (bool) $this->option('overwrite-region');
        if ($this->option('no-geocode') === false && in_array(strtolower((string) $this->option('source')), ['coords', 'both'], true)) {
            $this->warn('ไม่รองรับ reverse geocode แล้ว — ใช้รายการจังหวัดในระบบ (เมนู ภูมิภาคและสายงาน → จังหวัด)');
        }
        $previewLimit = max(1, (int) $this->option('preview'));
        $processLimit = $this->option('limit') !== null && $this->option('limit') !== ''
            ? max(1, (int) $this->option('limit'))
            : null;

        $query = Factory::query()
            ->with('parentZone:id,parent_id,parent_zone_name')
            ->orderBy('id');

        if (! $this->option('include-inactive')) {
            $query->where('inactive', 0);
        }

        if ($onlyMissing) {
            $query->whereNull('parent_zone_id');
        }

        $totalCandidates = (clone $query)->count();
        $this->newLine();
        $this->line($dryRun
            ? '<fg=yellow>โหมด DRY RUN</> — ไม่บันทึกข้อมูล'
            : '<fg=green>โหมดบันทึกจริง</>');
        $this->line('เงื่อนไข: '.($onlyMissing ? 'เฉพาะที่ยังไม่ระบุเขต' : 'ทุกรายการตาม query'));
        $this->line('แหล่งข้อมูล: รายการจังหวัดในระบบ — เทียบจากชื่อ/ที่อยู่/หมายเหตุ');
        $this->line('ผู้สมัครในเงื่อนไข: <info>'.$totalCandidates.'</info> รายการ');

        $stats = [
            'processed' => 0,
            'resolved' => 0,
            'updated' => 0,
            'skipped_has_route' => 0,
            'skipped_no_match' => 0,
            'skipped_already' => 0,
        ];

        $previewRows = [];

        foreach ($query->cursor() as $factory) {
            if ($processLimit !== null && $stats['processed'] >= $processLimit) {
                break;
            }

            $stats['processed']++;

            if ($factory->parent_zone_id && $factory->parentZone?->isRoute()) {
                $stats['skipped_has_route']++;

                continue;
            }

            if ($factory->parent_zone_id && $onlyMissing) {
                $stats['skipped_already']++;

                continue;
            }

            if ($factory->parent_zone_id && ! $overwriteRegion) {
                $stats['skipped_already']++;

                continue;
            }

            $match = $assigner->resolveForFactory($factory);

            if ($match === null) {
                $stats['skipped_no_match']++;

                continue;
            }

            $region = $regionsByCode->get($match['region_code']);
            if ($region === null) {
                $stats['skipped_no_match']++;

                continue;
            }

            $stats['resolved']++;

            $displayName = $factory->shot_name ?: $factory->full_name;

            if (count($previewRows) < $previewLimit) {
                $previewRows[] = [
                    $factory->id,
                    $factory->factory_code ?? '—',
                    mb_strimwidth((string) $displayName, 0, 40, '…'),
                    $match['province'],
                    $match['region_code'],
                    $match['source'],
                ];
            }

            if ($dryRun) {
                continue;
            }

            DB::table('tb_factory')->where('id', $factory->id)->update([
                'parent_zone_id' => $region->id,
                'updated_at' => now(),
                'update_by' => 0,
            ]);
            DB::table('tb_factory_parent_zone')->insertOrIgnore([
                'factory_id' => $factory->id,
                'parent_zone_id' => $region->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $stats['updated']++;
        }

        if ($previewRows !== []) {
            $this->newLine();
            $this->table(
                ['ID', 'รหัส', 'ชื่อ', 'จังหวัด', 'ภูมิภาค', 'แหล่ง'],
                $previewRows
            );
        }

        $this->newLine();
        $this->table(
            ['รายการ', 'จำนวน'],
            collect($stats)->map(fn ($v, $k) => [$k, $v])->values()->all()
        );

        if ($dryRun) {
            $this->info('ยังไม่มีการบันทึก — ใส่ --execute เมื่อตรวจสอบแล้ว');
        } else {
            $this->info("บันทึกภูมิภาคแล้ว {$stats['updated']} รายการ");
        }

        return self::SUCCESS;
    }
}
