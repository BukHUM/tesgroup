<?php

namespace App\Console\Commands;

use App\Services\Transaction\CollectionTransactionCleaner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ClearCollectionTransactionsCommand extends Command
{
    protected $signature = 'transactions:clear-all
                            {--include-inactive : รวมรายการที่ inactive=1}
                            {--skip-archive : ไม่ลบข้อมูลใน tb_transaction_*_archive}
                            {--sample=10 : จำนวนตัวอย่าง ref_no ใน dry-run}
                            {--execute : ลบจริง (ค่าเริ่มต้น dry-run)}';

    protected $description = 'ล้างบันทึกรายการเก็บขนทั้งหมดและตารางที่เกี่ยวข้อง (สำหรับทดสอบ seeder ใหม่)';

    public function handle(CollectionTransactionCleaner $cleaner): int
    {
        if (! Schema::hasTable('tb_transaction')) {
            $this->error('ไม่พบตาราง tb_transaction');

            return self::FAILURE;
        }

        $includeInactive = (bool) $this->option('include-inactive');
        $includeArchive = ! $this->option('skip-archive');
        $sampleLimit = max(1, (int) $this->option('sample'));
        $dryRun = ! $this->option('execute');

        $preview = $cleaner->preview($includeInactive, $includeArchive, $sampleLimit);

        $this->newLine();
        $this->line($dryRun
            ? '<fg=yellow>โหมด DRY RUN</> — แสดงจำนวนที่จะลบเท่านั้น'
            : '<fg=red>โหมดลบจริง</> — ข้อมูลจะถูกลบถาวร');
        $this->line('รวม inactive: <info>'.($includeInactive ? 'ใช่' : 'ไม่').'</info>');
        $this->line('รวม archive: <info>'.($includeArchive ? 'ใช่' : 'ไม่').'</info>');

        $this->table(
            ['รายการ', 'จำนวน'],
            [
                ['tb_transaction (+ archive)', $preview['transactions']],
                ['tb_transaction_dtl (+ archive)', $preview['transaction_details']],
                ['tb_transaction_worker', $preview['transaction_workers']],
                ['tb_transaction_sign (+ archive)', $preview['transaction_signs']],
                ['tb_transaction_emp (+ archive)', $preview['transaction_employees']],
                ['tb_collection_satisfaction', $preview['collection_satisfactions']],
                ['tb_collection_satisfaction_media', $preview['collection_satisfaction_media']],
                ['tb_line_message_log', $preview['line_message_logs']],
                ['tb_factory_visit', $preview['factory_visits']],
                ['tb_factory_visit_transaction', $preview['factory_visit_transactions']],
                ['tb_checkin (tx/car/emp)', $preview['checkins']],
                ['tb_transaction_recurrence_series', $preview['recurrence_series']],
                ['tb_transaction_ref_daily_seq', $preview['ref_daily_seq']],
            ]
        );

        if (! empty($preview['sample_ref_nos'])) {
            $this->newLine();
            $this->line('<comment>ตัวอย่าง ref_no:</comment> '.implode(', ', $preview['sample_ref_nos']));
        }

        if ($preview['transactions'] === 0 && $preview['factory_visits'] === 0) {
            $this->info('ไม่พบข้อมูลที่จะลบ');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->newLine();
            $this->info('ยังไม่มีการลบ (dry-run)');
            $this->line('รันใหม่พร้อม <comment>--execute</comment> เพื่อลบจริง');

            return self::SUCCESS;
        }

        if (! $this->allowedToExecute()) {
            $this->error('ลบจริงได้เฉพาะ APP_ENV=local หรือตั้ง COLLECTION_TRANSACTION_CLEAR=true ใน .env');

            return self::FAILURE;
        }

        if ($this->input->isInteractive()) {
            if (! $this->confirm('ยืนยันลบบันทึกรายการเก็บขนทั้งหมด? (ย้อนกลับไม่ได้)', false)) {
                $this->warn('ยกเลิก');

                return self::SUCCESS;
            }
        }

        $result = $cleaner->clear($includeInactive, $includeArchive);

        $this->newLine();
        $this->info(sprintf(
            'ลบแล้ว: %d รายการหลัก, %d รายละเอียด, %d factory visit',
            $result['transactions'],
            $result['transaction_details'],
            $result['factory_visits'],
        ));

        return self::SUCCESS;
    }

    protected function allowedToExecute(): bool
    {
        if (filter_var(env('COLLECTION_TRANSACTION_CLEAR', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        return app()->environment('local');
    }
}
