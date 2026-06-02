<?php

namespace App\Console\Commands;

use App\Models\Hospital;
use App\Services\GooglePlacesSearchService;
use App\Services\HospitalCoordinateFillService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FillHospitalCoordinatesCommand extends Command
{
    protected $signature = 'hospitals:fill-coordinates
                            {--execute : บันทึกพิกัดจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--provider=auto : แหล่งค้นหา auto|google|osm — auto ใช้ Google ก่อน (ต้องมี API key)}
                            {--limit= : จำกัดจำนวนที่ประมวลผล}
                            {--preview=30 : จำนวนตัวอย่างในตาราง}
                            {--include-inactive : รวมโรงที่ inactive=1}
                            {--sleep=250 : หน่วง ms ระหว่างเรียก API ค้นหา}
                            {--max-calls=500 : จำกัดจำนวนเรียก API ต่อรอบ}
                            {--overwrite : ทับพิกัดเดิม (ค่าเริ่มต้นเฉพาะที่ยังไม่มีพิกัด)}';

    protected $description = 'ค้นหาพิกัดโรงพยาบาลจาก Google Places (หรือ OpenStreetMap) แล้วบันทึก latitude/longitude — รัน dry-run ก่อน';

    public function handle(
        HospitalCoordinateFillService $fillService,
        GooglePlacesSearchService $placesSearch,
    ): int {
        if (! Schema::hasTable('tb_hospital')) {
            $this->error('ไม่พบตาราง tb_hospital');

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $overwrite = (bool) $this->option('overwrite');
        $provider = strtolower((string) $this->option('provider'));
        if (! in_array($provider, ['auto', 'google', 'osm'], true)) {
            $this->error('ค่า --provider ต้องเป็น auto, google หรือ osm');

            return self::FAILURE;
        }

        if ($provider === 'google' && ! $placesSearch->isConfigured()) {
            $this->error('ยังไม่ได้ตั้ง GOOGLE_MAPS_API_KEY — ใส่ใน .env หรือใช้ --provider=osm / auto');

            return self::FAILURE;
        }

        $sleepMs = max(0, (int) $this->option('sleep'));
        $maxCalls = max(0, (int) $this->option('max-calls'));
        $previewLimit = max(1, (int) $this->option('preview'));
        $processLimit = $this->option('limit') !== null && $this->option('limit') !== ''
            ? max(1, (int) $this->option('limit'))
            : null;

        $query = Hospital::query()->orderBy('id');

        if (! $this->option('include-inactive')) {
            $query->where('inactive', 0);
        }

        if (! $overwrite) {
            $query->withoutCoordinates();
        }

        $totalCandidates = (clone $query)->count();

        $this->newLine();
        $this->line($dryRun
            ? '<fg=yellow>โหมด DRY RUN</> — ไม่บันทึกข้อมูล'
            : '<fg=green>โหมดบันทึกจริง</>');
        $this->line('ผู้ให้บริการค้นหา: '.$provider.($placesSearch->isConfigured() ? ' (มี Google API key)' : ' (ไม่มี Google key — ใช้ OSM เมื่อ auto)'));
        $this->line('เงื่อนไข: '.($overwrite ? 'ทับพิกัดเดิมได้' : 'เฉพาะที่ยังไม่มีพิกัด'));
        $this->line('ผู้สมัครในเงื่อนไข: <info>'.$totalCandidates.'</info> รายการ');

        $stats = [
            'processed' => 0,
            'resolved' => 0,
            'updated' => 0,
            'skipped_no_query' => 0,
            'skipped_no_match' => 0,
            'api_calls' => 0,
        ];

        $previewRows = [];

        foreach ($query->cursor() as $hospital) {
            if ($processLimit !== null && $stats['processed'] >= $processLimit) {
                break;
            }
            if ($maxCalls > 0 && $stats['api_calls'] >= $maxCalls) {
                $this->warn('ถึงขีด --max-calls แล้ว — หยุดรอบนี้');

                break;
            }

            $stats['processed']++;

            $searchQuery = $fillService->buildSearchQuery($hospital);
            if ($searchQuery === '') {
                $stats['skipped_no_query']++;

                continue;
            }

            if ($sleepMs > 0 && $stats['api_calls'] > 0) {
                usleep($sleepMs * 1000);
            }

            $stats['api_calls']++;
            $match = $fillService->resolveCoordinates($hospital, $provider);

            if ($match === null) {
                $stats['skipped_no_match']++;

                continue;
            }

            $stats['resolved']++;

            if (count($previewRows) < $previewLimit) {
                $previewRows[] = [
                    $hospital->id,
                    $hospital->hospital_code ?? '—',
                    mb_strimwidth($hospital->hospital_name, 0, 28, '…'),
                    $match['lat'].', '.$match['lng'],
                    $match['provider'],
                    mb_strimwidth($match['label'], 0, 32, '…'),
                ];
            }

            if ($dryRun) {
                continue;
            }

            DB::table('tb_hospital')->where('id', $hospital->id)->update([
                'latitude' => $match['lat'],
                'longitude' => $match['lng'],
                'updated_at' => now(),
                'updated_by' => 0,
            ]);
            $stats['updated']++;
        }

        if ($previewRows !== []) {
            $this->newLine();
            $this->table(
                ['ID', 'รหัส', 'ชื่อ', 'พิกัด', 'แหล่ง', 'ผลลัพธ์ค้นหา'],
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
            if ($provider !== 'osm' && ! $placesSearch->isConfigured()) {
                $this->warn('แนะนำตั้ง GOOGLE_MAPS_API_KEY ใน .env เพื่อความแม่นยำ (ดู docs/GOOGLE_MAPS.md)');
            }
        } else {
            $this->info("บันทึกพิกัดแล้ว {$stats['updated']} รายการ");
        }

        return self::SUCCESS;
    }
}
