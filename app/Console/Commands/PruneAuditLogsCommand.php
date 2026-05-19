<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Services\AuditLogRetentionService;
use Illuminate\Console\Command;

class PruneAuditLogsCommand extends Command
{
    protected $signature = 'audit:prune {--days= : Override retention days}';

    protected $description = 'ลบ Audit Log ที่เก่ากว่าจำนวนวันที่ตั้งค่าไว้';

    public function handle(AuditLogRetentionService $retention): int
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

        if ($deleted > 0) {
            AuditLog::logActivity(
                'audit_prune',
                'ล้าง Audit Log เก่า (คำสั่ง audit:prune) '.number_format($deleted).' รายการ',
                [
                    'deleted' => $deleted,
                    'retention_days' => $retentionDays,
                    'cutoff' => $cutoff->toIso8601String(),
                ]
            );
        }

        $this->info(sprintf(
            'Pruned %d audit log(s) older than %d day(s) (before %s).',
            $deleted,
            $retentionDays,
            $cutoff->toDateTimeString()
        ));

        return self::SUCCESS;
    }
}
