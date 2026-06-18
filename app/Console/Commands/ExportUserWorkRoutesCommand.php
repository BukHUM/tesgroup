<?php

namespace App\Console\Commands;

use App\Services\UserWorkRouteTransferService;
use Illuminate\Console\Command;

class ExportUserWorkRoutesCommand extends Command
{
    protected $signature = 'users:export-work-routes
                            {--output= : บันทึกเป็นไฟล์ JSON (ค่าเริ่มต้นพิมพ์ stdout)}';

    protected $description = 'ส่งออกสายงานพนักงานเป็น JSON จับคู่ด้วย user_code (TESM563) สำหรับนำไป import บน staging';

    public function handle(UserWorkRouteTransferService $service): int
    {
        $payload = $service->exportPayload();
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $this->error('encode JSON ไม่สำเร็จ');

            return self::FAILURE;
        }

        $output = trim((string) $this->option('output'));
        if ($output !== '') {
            $path = str_starts_with($output, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:/', $output)
                ? $output
                : base_path($output);
            file_put_contents($path, $json);
            $this->info("ส่งออก {$path} — ".count($payload['users']).' คน');
        } else {
            $this->line($json);
        }

        return self::SUCCESS;
    }
}
