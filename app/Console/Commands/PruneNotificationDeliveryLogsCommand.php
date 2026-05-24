<?php

namespace App\Console\Commands;

use App\Services\AppSettingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneNotificationDeliveryLogsCommand extends Command
{
    protected $signature = 'notification:prune-delivery-logs {--days= : เก็บกี่วัน (default จาก app settings หรือ 90)}';

    protected $description = 'ลบประวัติการส่งอีเมล (tb_notification_delivery_log) ที่เก่ากว่าจำนวนวันที่กำหนด';

    public function handle(AppSettingService $appSettings): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null && $daysOption !== ''
            ? max(1, (int) $daysOption)
            : max(1, (int) $appSettings->getInt('notification_delivery_log_retention_days', 90));

        $cutoff = now()->subDays($days);

        $deleted = DB::table('tb_notification_delivery_log')
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("ลบ {$deleted} รายการ (เก่ากว่า {$days} วัน, ก่อน {$cutoff->format('Y-m-d H:i')})");

        return self::SUCCESS;
    }
}
