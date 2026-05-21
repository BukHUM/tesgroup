<?php

namespace App\Console\Commands;

use App\Services\LineMessagingService;
use Illuminate\Console\Command;

class LinePushTestCommand extends Command
{
    protected $signature = 'line:push-test {userId : LINE userId (U...)} {--message= : ข้อความทดสอบ}';

    protected $description = 'ส่งข้อความทดสอบผ่าน LINE Messaging API';

    public function handle(LineMessagingService $line): int
    {
        if (! $line->isConfigured()) {
            $this->error('ตั้งค่า LINE_CHANNEL_ACCESS_TOKEN ใน .env ก่อน');

            return self::FAILURE;
        }

        $userId = $this->argument('userId');
        $message = $this->option('message') ?: '[TES] ทดสอบการแจ้งเตือน LINE จากระบบ';

        $result = $line->pushText($userId, $message, null, null, 'test');

        if ($result['ok'] ?? false) {
            $this->info('ส่งข้อความสำเร็จ');

            return self::SUCCESS;
        }

        $this->error($result['error'] ?? $result['reason'] ?? 'ส่งไม่สำเร็จ');

        return self::FAILURE;
    }
}
