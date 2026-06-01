<?php

namespace App\Console\Commands;

use App\Services\ChannelSettingsService;
use App\Services\NotificationRuleService;
use Illuminate\Console\Command;

class NotificationImportEnvCommand extends Command
{
    protected $signature = 'notification:import-env
                            {--channel= : line หรือ email — ว่าง = ทั้งคู่}
                            {--overwrite : เขียนทับค่าใน DB}
                            {--seed-rules : seed กฎเหตุการณ์ default}';

    protected $description = 'นำเข้าการตั้งค่า notification จาก .env เข้าฐานข้อมูล';

    public function handle(ChannelSettingsService $channelSettings, NotificationRuleService $rules): int
    {
        $channel = $this->option('channel');
        $overwrite = (bool) $this->option('overwrite');
        $total = 0;

        $channels = match ($channel) {
            'line', 'email', 'portal' => [$channel],
            null, '' => ['line', 'email', 'portal'],
            default => null,
        };

        if ($channels === null) {
            $this->error('channel ต้องเป็น line, email หรือ portal');

            return self::FAILURE;
        }

        foreach ($channels as $ch) {
            $count = $channelSettings->importFromEnv($ch, $overwrite);
            $total += $count;
            $this->info("{$ch}: นำเข้า {$count} คีย์");
        }

        if ($this->option('seed-rules')) {
            $inserted = $rules->seedDefaults(onlyMissing: ! $overwrite);
            $this->info("rules: seed/อัปเดต {$inserted} รายการใหม่");
        }

        $this->info("รวมนำเข้า {$total} คีย์");

        return self::SUCCESS;
    }
}
