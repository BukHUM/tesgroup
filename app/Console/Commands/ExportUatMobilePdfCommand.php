<?php

namespace App\Console\Commands;

use App\Services\UatMobilePdfExporter;
use Illuminate\Console\Command;

class ExportUatMobilePdfCommand extends Command
{
    protected $signature = 'uat:export-mobile-pdf
                            {--output=docs/uat/UAT_TEST_KIT.pdf : path บันทึก PDF (relative จาก project root)}';

    protected $description = 'สร้าง PDF ชุดทดสอบ UAT แอปมือถือ พร้อม QR Code จริงจากฐานข้อมูล';

    public function handle(UatMobilePdfExporter $exporter): int
    {
        $output = trim((string) $this->option('output'));
        if ($output === '') {
            $output = 'docs/uat/UAT_TEST_KIT.pdf';
        }

        try {
            $path = $exporter->saveToFile($output);
        } catch (\Throwable $e) {
            $this->error('สร้าง PDF ไม่สำเร็จ: '.$e->getMessage());

            return self::FAILURE;
        }

        $data = $exporter->collectTestData();
        $qrCount = collect($data['qr_sections'])->sum(fn (array $s) => count($s['items']));

        $this->info('บันทึก PDF แล้ว: '.$path);
        $this->line('QR ในเอกสาร: '.$qrCount.' รายการ');
        if ($data['transaction']) {
            $this->line('รายการขนส่งแนะนำ: '.($data['transaction']->ref_no ?? '—'));
        }
        if ($data['driver']) {
            $this->line('คนขับ: '.($data['driver']->uname ?? '—').' → QR '.($data['driver']->qrcode ?? '—'));
        }

        return self::SUCCESS;
    }
}
