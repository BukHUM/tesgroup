<?php

namespace App\Console\Commands;

use App\Services\TransactionWorkerBackfillService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class BackfillTransactionWorkersCommand extends Command
{
    protected $signature = 'transactions:backfill-workers
                            {--execute : บันทึก tb_transaction_worker จริง (ค่าเริ่มต้นคือ dry-run)}
                            {--force : ลบ worker เดิมของรายการแล้วสร้างใหม่จากหัวรายการ}';

    protected $description = 'เติม tb_transaction_worker จาก driver_id / worker_id1–5 บนหัวรายการ (กรณี migration สร้างตารางแต่ยังไม่ backfill)';

    public function handle(TransactionWorkerBackfillService $service): int
    {
        if (! Schema::hasTable('tb_transaction_worker')) {
            $this->error('ไม่พบตาราง tb_transaction_worker');

            return self::FAILURE;
        }

        $preview = $service->preview();
        $execute = (bool) $this->option('execute');

        $this->table(
            ['รายการ', 'ค่า'],
            [
                ['ตารางต้นทาง', implode(', ', $preview['tables']) ?: '—'],
                ['ลิงก์ worker ใน DB ปัจจุบัน', $preview['existing_links']],
                ['รายการที่มี driver/worker บนหัว', $preview['transactions_with_personnel']],
                ['แถวที่จะ insert (ประมาณ)', $preview['would_insert']],
            ],
        );

        if (! $execute) {
            $this->newLine();
            $this->warn('โหมด dry-run — ยังไม่ได้แก้ DB');
            $this->line('รันซ้ำพร้อม --execute เพื่อ backfill');

            return self::SUCCESS;
        }

        $stats = $service->backfill(onlyMissing: ! $this->option('force'));
        $this->info("backfill เรียบร้อย {$stats['inserted']} แถว");

        return self::SUCCESS;
    }
}
