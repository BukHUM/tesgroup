<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Services\ApplicationLogRetentionService;
use Illuminate\Console\Command;

class PruneApplicationLogsCommand extends Command
{
    protected $signature = 'logs:prune {--days= : Override retention days}';

    protected $description = 'ลบไฟล์ .log ใน storage/logs ที่เก่ากว่าจำนวนวันที่ตั้งค่าไว้';

    public function handle(ApplicationLogRetentionService $retention): int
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

        if ($deleted !== []) {
            AuditLog::logActivity(
                'clear_logs',
                'ลบไฟล์ log แอป (คำสั่ง logs:prune) '.count($deleted).' ไฟล์',
                [
                    'deleted_files' => $deleted,
                    'retention_days' => $retentionDays,
                    'cutoff' => $cutoff->toIso8601String(),
                ]
            );
        }

        $this->info(sprintf(
            'Deleted %d log file(s) older than %d day(s) (before %s).',
            count($deleted),
            $retentionDays,
            $cutoff->toDateTimeString()
        ));

        return self::SUCCESS;
    }
}
