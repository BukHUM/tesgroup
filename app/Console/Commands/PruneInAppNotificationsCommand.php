<?php

namespace App\Console\Commands;

use App\Services\InAppNotificationRetentionService;
use Illuminate\Console\Command;

class PruneInAppNotificationsCommand extends Command
{
    protected $signature = 'notification:prune-in-app {--days= : Override retention days}';

    protected $description = 'ลบการแจ้งเตือนในกระดิ่ง (tb_notifications) ที่เก่ากว่าจำนวนวันที่ตั้งค่าไว้';

    public function handle(InAppNotificationRetentionService $retention): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null && $daysOption !== ''
            ? (int) $daysOption
            : null;

        if ($days !== null && ! in_array($days, $retention->allowedDays(), true)) {
            $this->error('จำนวนวันไม่ถูกต้อง ต้องเป็นหนึ่งใน: '.implode(', ', $retention->allowedDays()));

            return self::FAILURE;
        }

        $retentionDays = $days ?? $retention->currentDays();
        $cutoff = $retention->cutoffDate($retentionDays);
        $deleted = $retention->pruneExpired($retentionDays);

        $this->info(sprintf(
            'ลบ %d การแจ้งเตือน (เก่ากว่า %d วัน, ก่อน %s)',
            $deleted,
            $retentionDays,
            $cutoff->format('Y-m-d H:i')
        ));

        return self::SUCCESS;
    }
}
