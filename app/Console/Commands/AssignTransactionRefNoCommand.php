<?php

namespace App\Console\Commands;

use App\Services\TransactionRefNoService;
use Illuminate\Console\Command;

class AssignTransactionRefNoCommand extends Command
{
    protected $signature = 'transactions:assign-ref-no
                            {--dry-run : Preview counts without writing}
                            {--table= : Only tb_transaction or tb_transaction_archive}';

    protected $description = 'Backfill ref_no เป็นรูปแบบ TN-yymmddxxxxx สำหรับรายการที่ ref_no ว่าง';

    public function handle(TransactionRefNoService $refNoService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $table = $this->option('table');

        if ($dryRun) {
            $this->warn('Dry run — ไม่บันทึกลงฐานข้อมูล');
        }

        if ($table !== null && $table !== '') {
            $result = $refNoService->backfillTable((string) $table, $dryRun);
            $this->reportTable((string) $table, $result);

            return self::SUCCESS;
        }

        $results = $refNoService->backfillAll($dryRun);
        $this->reportTable('tb_transaction', $results['live']);
        if (($results['archive']['updated'] ?? 0) > 0 || ($results['archive']['dates'] ?? 0) > 0) {
            $this->reportTable('tb_transaction_archive', $results['archive']);
        }

        return self::SUCCESS;
    }

    /**
     * @param  array{updated: int, skipped: int, dates: int}  $result
     */
    private function reportTable(string $table, array $result): void
    {
        $this->info(sprintf(
            '%s: %d วัน, %d รายการ%s',
            $table,
            $result['dates'],
            $result['updated'],
            $this->option('dry-run') ? ' (dry-run)' : ' อัปเดตแล้ว',
        ));
    }
}
