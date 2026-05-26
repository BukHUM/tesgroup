<?php

namespace App\Console\Commands;

use App\Services\TransactionTankBackfillService;
use Illuminate\Console\Command;

class BackfillTransactionTanksFromCsvCommand extends Command
{
    protected $signature = 'transaction:backfill-tanks-from-csv
                            {--table=tb_transaction : tb_transaction or tb_transaction_archive}
                            {--dry-run : แสดงผลโดยไม่ insert}
                            {--limit= : จำกัดจำนวนรายการหัวธุรกรรม}
                            {--run : บันทึกจริง (ไม่มี = dry-run)}';

    protected $description = 'Phase 3 — สร้าง tb_transaction_dtl จาก tank_ids (CSV) สำหรับรายการที่ยังไม่มี dtl';

    public function handle(TransactionTankBackfillService $service): int
    {
        $table = $this->option('table');
        $dryRun = ! $this->option('run');
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        if ($dryRun) {
            $this->warn('โหมด dry-run — ใส่ --run เพื่อ insert จริง');
        }

        $stats = $service->backfillTable($table, $dryRun, $limit);

        $this->table(
            ['Metric', 'Count'],
            collect($stats)->map(fn ($v, $k) => [$k, $v])->values()->all()
        );

        return self::SUCCESS;
    }
}
