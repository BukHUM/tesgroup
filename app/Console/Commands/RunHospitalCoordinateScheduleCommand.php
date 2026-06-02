<?php

namespace App\Console\Commands;

use App\Services\HospitalCoordinateScheduleService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class RunHospitalCoordinateScheduleCommand extends Command
{
    protected $signature = 'hospitals:fill-coordinates-scheduled';

    protected $description = 'รันเติมพิกัดตามตารางเวลาที่ตั้งไว้ (เฉพาะรอบที่ตรงเวลา)';

    public function handle(HospitalCoordinateScheduleService $scheduleService): int
    {
        if (! $scheduleService->shouldRunNow()) {
            return self::SUCCESS;
        }

        $settings = $scheduleService->get();
        $this->info('เริ่มเติมพิกัดอัตโนมัติ — รอบ '.now()->format('H:i'));
        $this->line('จำกัดต่อรอบ: '.$settings['limit_per_run'].' รายการ · API สูงสุด '.$settings['max_calls']);

        try {
            $exitCode = Artisan::call('hospitals:fill-coordinates', $scheduleService->artisanOptions());
            $output = trim(Artisan::output());
            $summary = $this->extractSummary($output);

            $scheduleService->recordLastRun($summary);

            if ($exitCode !== self::SUCCESS) {
                Log::warning('Hospital coordinate scheduled run failed', [
                    'exit_code' => $exitCode,
                    'summary' => $summary,
                ]);
                $this->error($summary);

                return self::FAILURE;
            }

            $this->info($summary);
            Log::info('Hospital coordinate scheduled run completed', ['summary' => $summary]);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $message = 'เติมพิกัดอัตโนมัติล้มเหลว: '.$e->getMessage();
            $scheduleService->recordLastRun($message);
            Log::error('Hospital coordinate scheduled run exception', [
                'message' => $e->getMessage(),
            ]);
            $this->error($message);

            return self::FAILURE;
        }
    }

    private function extractSummary(string $output): string
    {
        if ($output === '') {
            return 'เติมพิกัดอัตโนมัติเสร็จ (ไม่มี output)';
        }

        if (preg_match('/บันทึกพิกัดแล้ว\s+(\d+)\s+รายการ/u', $output, $m) === 1) {
            return 'บันทึกพิกัดอัตโนมัติ '.$m[1].' รายการ · '.now()->format('d/m/Y H:i');
        }

        if (preg_match('/updated:\s*(\d+)/i', $output, $m) === 1) {
            return 'บันทึกพิกัดอัตโนมัติ '.$m[1].' รายการ · '.now()->format('d/m/Y H:i');
        }

        return mb_strimwidth(str_replace("\n", ' ', $output), 0, 200, '…');
    }
}
