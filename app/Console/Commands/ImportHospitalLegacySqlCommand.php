<?php

namespace App\Console\Commands;

use App\Services\HospitalLegacyFieldSyncService;
use Illuminate\Console\Command;

class ImportHospitalLegacySqlCommand extends Command
{
    protected $signature = 'hospitals:import-legacy-sql
                            {sql-file=data-log/tb_hospital_202606071317.sql : path ไปยังไฟล์ SQL dump}
                            {--execute : บันทึกจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--limit= : จำกัดจำนวนโรงพยาบาลที่ประมวลผล}
                            {--preview=20 : จำนวนตัวอย่างที่จะอัปเดต}';

    protected $description = 'อัปเดต hospital_code, ประเภทโรงพยาบาล และ payment_type1 (กฎคิดเงิน) จาก SQL dump TES เดิม';

    public function handle(HospitalLegacyFieldSyncService $sync): int
    {
        $path = (string) $this->argument('sql-file');
        if (! is_file(base_path($path)) && is_file($path)) {
            $fullPath = $path;
        } elseif (is_file(base_path($path))) {
            $fullPath = base_path($path);
        } else {
            $this->error("ไม่พบไฟล์: {$path}");

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $limit = $this->option('limit') !== null && $this->option('limit') !== ''
            ? max(1, (int) $this->option('limit'))
            : null;

        $this->line($dryRun
            ? '<fg=yellow>โหมด DRY RUN</> — ยังไม่บันทึก'
            : '<fg=green>โหมดบันทึกจริง</>');

        $stats = $sync->syncFromSqlFile($fullPath, ! $dryRun, $limit);

        $this->table(
            ['แถวใน SQL', 'จับคู่ได้', 'อัปเดต', 'ไม่เปลี่ยน', 'ไม่พบคู่', 'ไม่มีข้อมูล', 'รหัสซ้ำ', 'SQL code ซ้ำ'],
            [[
                $stats['legacy_rows'],
                $stats['matched'],
                $stats['updated'],
                $stats['unchanged'],
                $stats['not_found'],
                $stats['skipped_no_data'],
                $stats['code_conflict'],
                $stats['duplicate_legacy_code'],
            ]]
        );

        $previewLimit = max(1, (int) ($this->option('preview') ?: 20));
        $samples = $sync->previewSamples($fullPath, $previewLimit);

        if ($samples !== []) {
            $this->newLine();
            $this->info('ตัวอย่างที่จะอัปเดต:');
            $this->table(
                ['ID', 'รหัสเดิม', 'รหัสใหม่', 'ประเภท', 'คิดเงิน'],
                collect($samples)->map(function (array $row) {
                    $h = $row['hospital'];
                    $legacy = $row['legacy'];
                    $changes = $row['changes'];

                    return [
                        $h->id,
                        $h->hospital_code ?? '—',
                        $changes['hospital_code'] ?? '—',
                        $legacy['hospital_type'] ?? '—',
                        $changes['payment_type1'] ?? ($legacy['payment_type1'] ?? '—'),
                    ];
                })->all()
            );
        }

        if ($dryRun && $stats['updated'] > 0) {
            $this->newLine();
            $this->line('รันจริง: <info>php artisan hospitals:import-legacy-sql --execute</info>');
        }

        $this->newLine();
        $this->line('จับคู่ด้วย: hospital_code → old_hospital_id');
        $this->line('อัปเดต: รหัสโรงพยาบาล, hospital_type_id, payment_type1 (กฎคิดเงิน)');

        return self::SUCCESS;
    }
}
