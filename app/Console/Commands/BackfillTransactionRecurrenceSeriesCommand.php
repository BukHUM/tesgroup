<?php

namespace App\Console\Commands;

use App\Services\TransactionRecurrenceSeriesBackfillService;
use Illuminate\Console\Command;

class BackfillTransactionRecurrenceSeriesCommand extends Command
{
    protected $signature = 'transactions:backfill-recurrence-series
                            {--series= : Backfill a single recurrence_series_id (UUID)}
                            {--dry-run : Report how many series would be backfilled without writing}';

    protected $description = 'สร้าง metadata ชุดรายการล่วงหน้าที่ขาดหาย (ชุดเก่าก่อนมี tb_transaction_recurrence_series)';

    public function handle(TransactionRecurrenceSeriesBackfillService $backfill): int
    {
        $seriesId = $this->option('series');
        $seriesId = is_string($seriesId) && trim($seriesId) !== '' ? trim($seriesId) : null;
        $dryRun = (bool) $this->option('dry-run');

        $pending = $backfill->seriesIdsNeedingBackfill($seriesId);
        if ($pending->isEmpty()) {
            $this->info('ไม่พบชุดที่ต้อง backfill');

            return self::SUCCESS;
        }

        $this->line(sprintf('พบ %d ชุดที่ยังไม่มี metadata', $pending->count()));

        if ($dryRun) {
            foreach ($pending as $id) {
                $this->line("  - {$id}");
            }

            return self::SUCCESS;
        }

        $result = $backfill->backfill($seriesId, false);

        $this->info(sprintf(
            'Backfill เสร็จ: สร้าง %d ชุด, ข้าม %d ชุด',
            $result['created'],
            $result['skipped'],
        ));

        foreach ($result['errors'] as $error) {
            $this->error($error);
        }

        return $result['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
