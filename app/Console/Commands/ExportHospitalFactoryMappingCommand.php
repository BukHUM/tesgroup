<?php

namespace App\Console\Commands;

use App\Exports\SpreadsheetExporter;
use App\Services\HospitalFactoryMappingService;
use Illuminate\Console\Command;

class ExportHospitalFactoryMappingCommand extends Command
{
    protected $signature = 'hospitals:export-factory-mapping
                            {--output= : บันทึกเป็นไฟล์ .xlsx (ไม่ระบุ = แสดงสรุปในคอนโซล)}';

    protected $description = 'ส่งออกรายการ โรงพยาบาล → โรงกำจัด (จากสัญญา / แผน / ประวัติ / สายงาน)';

    public function handle(HospitalFactoryMappingService $service): int
    {
        $rows = $service->exportRows();
        $output = trim((string) $this->option('output'));

        if ($output !== '') {
            $path = $output;
            if (! str_ends_with(strtolower($path), '.xlsx')) {
                $path .= '.xlsx';
            }

            SpreadsheetExporter::saveToFile($this->headers(), $rows, $path, 'รพ-โรงกำจัด');
            $this->info('บันทึกแล้ว: '.$path.' ('.$rows->count().' แถว)');

            return self::SUCCESS;
        }

        $this->info('รายการ โรงพยาบาล → โรงกำจัด ('.$rows->count().' แถว)');
        $this->table($this->headers(), $rows->take(20)->all());

        if ($rows->count() > 20) {
            $this->line('… และอีก '.($rows->count() - 20).' แถว — ใช้ --output=path.xlsx เพื่อส่งออกทั้งหมด');
        }

        $withoutPrimary = $rows->filter(fn (array $row) => ($row[9] ?? '') === 'ไม่ระบุ')->count();
        if ($withoutPrimary > 0) {
            $this->warn('โรงที่ยังไม่ระบุโรงกำจัดหลัก: '.$withoutPrimary.' แห่ง');
        }

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function headers(): array
    {
        return app(HospitalFactoryMappingService::class)->exportHeaders();
    }
}
