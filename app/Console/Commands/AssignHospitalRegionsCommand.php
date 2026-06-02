<?php

namespace App\Console\Commands;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Services\HospitalRegionAssignerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AssignHospitalRegionsCommand extends Command
{
    protected $signature = 'hospitals:assign-regions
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

    protected $description = 'ระบุภูมิภาคให้โรงพยาบาลอัตโนมัติจากจังหวัดในข้อความหรือพิกัด — รัน dry-run ก่อนเสมอ';

    public function handle(HospitalRegionAssignerService $assigner): int
    {
        if (! Schema::hasTable('tb_hospital') || ! Schema::hasColumn('tb_hospital', 'parent_zone_id')) {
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
        $source = strtolower((string) $this->option('source'));
        if (! in_array($source, ['text', 'coords', 'both', 'note'], true)) {
            $this->error('ค่า --source ต้องเป็น text, coords หรือ both');

            return self::FAILURE;
        }
        if ($source === 'note') {
            $source = 'text';
        }

        $useGeocode = ! $this->option('no-geocode') && in_array($source, ['both', 'coords'], true);
        $sleepMs = max(0, (int) $this->option('sleep'));
        $maxGeocode = max(0, (int) $this->option('max-geocode'));
        $previewLimit = max(1, (int) $this->option('preview'));
        $processLimit = $this->option('limit') !== null && $this->option('limit') !== ''
            ? max(1, (int) $this->option('limit'))
            : null;

        $query = Hospital::query()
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
        $this->line('แหล่งข้อมูล: '.$source.($useGeocode ? ' + reverse geocode' : ''));
        $this->line('ผู้สมัครในเงื่อนไข: <info>'.$totalCandidates.'</info> รายการ');

        $stats = [
            'processed' => 0,
            'resolved' => 0,
            'updated' => 0,
            'skipped_has_route' => 0,
            'skipped_no_match' => 0,
            'skipped_already' => 0,
            'geocode_calls' => 0,
        ];

        $previewRows = [];
        $geocodeCalls = 0;

        foreach ($query->cursor() as $hospital) {
            if ($processLimit !== null && $stats['processed'] >= $processLimit) {
                break;
            }

            $stats['processed']++;

            if ($hospital->parent_zone_id && $hospital->parentZone?->isRoute()) {
                $stats['skipped_has_route']++;

                continue;
            }

            if ($hospital->parent_zone_id && $onlyMissing) {
                $stats['skipped_already']++;

                continue;
            }

            if ($hospital->parent_zone_id && ! $overwriteRegion) {
                $stats['skipped_already']++;

                continue;
            }

            $canGeocode = $useGeocode
                && $hospital->hasCoordinates()
                && ($maxGeocode === 0 || $geocodeCalls < $maxGeocode);

            if ($canGeocode && $sleepMs > 0 && $geocodeCalls > 0) {
                usleep($sleepMs * 1000);
            }

            $match = $assigner->resolve($hospital, $source, $canGeocode);
            $geocodeCalls += $assigner->pullGeocodeHttpCallCount();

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

            if (count($previewRows) < $previewLimit) {
                $previewRows[] = [
                    $hospital->id,
                    $hospital->hospital_code ?? '—',
                    mb_strimwidth($hospital->hospital_name, 0, 40, '…'),
                    $match['province'],
                    $match['region_code'],
                    $match['source'],
                ];
            }

            if ($dryRun) {
                continue;
            }

            DB::table('tb_hospital')->where('id', $hospital->id)->update([
                'parent_zone_id' => $region->id,
                'updated_at' => now(),
                'updated_by' => 0,
            ]);
            $stats['updated']++;
        }

        $stats['geocode_calls'] = $geocodeCalls;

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
