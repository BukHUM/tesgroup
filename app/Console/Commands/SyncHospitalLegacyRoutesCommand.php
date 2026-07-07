<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Models\Hospital;
use App\Support\HospitalLegacyRouteMapper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncHospitalLegacyRoutesCommand extends Command
{
    protected $signature = 'hospitals:sync-legacy-routes
                            {--execute : บันทึกสายงานจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--sql-file= : นำ zone_id จากไฟล์ SQL dump มาอัปเดตก่อน (จับคู่ด้วย hospital_code)}
                            {--include-inactive : รวมโรงที่ inactive=1}
                            {--limit= : จำกัดจำนวนที่อัปเดต}
                            {--preview=25 : จำนวนตัวอย่างในตาราง dry-run}';

    protected $description = 'ผูกสายงานโรงพยาบาลจาก zone_id เดิม (TES) ให้ตรงกับสายในระบบปัจจุบัน';

    public function handle(): int
    {
        if (! SchemaCache::hasTable('tb_hospital') || ! SchemaCache::hasColumn('tb_hospital', 'zone_id')) {
            $this->error('ไม่พบ tb_hospital.zone_id');

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $sqlFile = $this->option('sql-file');
        $zoneImported = 0;

        if ($sqlFile) {
            $zoneImported = $this->importZoneIdsFromSql((string) $sqlFile, $dryRun);
            $this->line("นำเข้า zone_id จาก SQL: {$zoneImported} รายการ".($dryRun ? ' (dry-run)' : ''));
        }

        $stats = [
            'processed' => 0,
            'assigned' => 0,
            'already' => 0,
            'no_zone' => 0,
            'no_route' => 0,
            'skipped_inactive' => 0,
        ];

        $preview = [];
        $previewLimit = max(1, (int) ($this->option('preview') ?: 25));
        $processLimit = $this->option('limit') !== null && $this->option('limit') !== ''
            ? max(1, (int) $this->option('limit'))
            : null;

        $query = Hospital::query()->with('parentZone')->orderBy('id');
        if (! $this->option('include-inactive')) {
            $query->where('inactive', 0);
        }

        foreach ($query->cursor() as $hospital) {
            if ($processLimit !== null && $stats['processed'] >= $processLimit) {
                break;
            }

            $stats['processed']++;
            $zoneId = HospitalLegacyRouteMapper::normalizeZoneId($hospital->zone_id);
            if ($zoneId === null) {
                $stats['no_zone']++;

                continue;
            }

            $routeId = HospitalLegacyRouteMapper::routeIdForZoneId($zoneId);
            if ($routeId === null) {
                $stats['no_route']++;

                continue;
            }

            $current = (int) ($hospital->parent_zone_id ?? 0);
            if ($current === $routeId) {
                $stats['already']++;

                continue;
            }

            if (count($preview) < $previewLimit) {
                $preview[] = [
                    $hospital->id,
                    $hospital->hospital_code ?? '—',
                    mb_strimwidth((string) $hospital->hospital_name, 0, 36, '…'),
                    $zoneId,
                    $current ?: '—',
                    $routeId,
                ];
            }

            if ($dryRun) {
                $stats['assigned']++;

                continue;
            }

            DB::table('tb_hospital')->where('id', $hospital->id)->update([
                'parent_zone_id' => $routeId,
                'updated_at' => now(),
                'updated_by' => 0,
            ]);
            $stats['assigned']++;
        }

        $this->newLine();
        $this->line($dryRun
            ? '<fg=yellow>โหมด DRY RUN</> — ยังไม่บันทึก'
            : '<fg=green>บันทึกแล้ว</>');
        $this->table(
            ['ประมวลผล', 'จะผูก/เปลี่ยนสาย', 'ถูกต้องแล้ว', 'ไม่มี zone_id', 'ไม่มีสายในระบบ'],
            [[
                $stats['processed'],
                $stats['assigned'],
                $stats['already'],
                $stats['no_zone'],
                $stats['no_route'],
            ]]
        );

        if ($preview !== []) {
            $this->newLine();
            $this->info('ตัวอย่างที่จะอัปเดต (zone_id → route id):');
            $this->table(['ID', 'รหัส', 'ชื่อ', 'zone_id', 'parent_zone เดิม', 'route ใหม่'], $preview);
        }

        if ($dryRun && $stats['assigned'] > 0) {
            $this->newLine();
            $this->line('รันจริง: <info>php artisan hospitals:sync-legacy-routes --execute</info>');
            if ($sqlFile) {
                $this->line('พร้อม SQL: <info>php artisan hospitals:sync-legacy-routes --execute --sql-file='.$sqlFile.'</info>');
            }
        }

        return self::SUCCESS;
    }

    private function importZoneIdsFromSql(string $path, bool $dryRun): int
    {
        if (! is_file($path)) {
            $this->warn("ไม่พบไฟล์ SQL: {$path}");

            return 0;
        }

        require base_path('scripts/parse-legacy-hospital-sql.php');
        $rows = parseLegacyHospitalSql($path);
        $byCode = collect($rows)
            ->filter(fn (array $r) => filled($r['hospital_code'] ?? null))
            ->keyBy('hospital_code');

        $updated = 0;
        foreach (Hospital::query()->whereIn('hospital_code', $byCode->keys())->orderBy('id')->cursor() as $hospital) {
            $legacy = $byCode->get($hospital->hospital_code);
            $zoneId = HospitalLegacyRouteMapper::normalizeZoneId($legacy['zone_id'] ?? null);
            if ($zoneId === null || $zoneId === HospitalLegacyRouteMapper::normalizeZoneId($hospital->zone_id)) {
                continue;
            }

            if (! $dryRun) {
                DB::table('tb_hospital')->where('id', $hospital->id)->update([
                    'zone_id' => $zoneId,
                    'updated_at' => now(),
                    'updated_by' => 0,
                ]);
            }
            $updated++;
        }

        return $updated;
    }
}
