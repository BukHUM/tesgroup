<?php

namespace App\Console\Commands;

use App\Services\Factory\FactoryVisitWorkflowCleaner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ClearFactoryVisitWorkflowCommand extends Command
{
    protected $signature = 'factory-visits:clear-workflow
                            {--date= : วันที่ Y-m-d (ค่าเริ่มต้นวันนี้; ใช้กับ scope demo/date)}
                            {--scope=demo : demo=ล้าง FV-DEMO-/seeder, date=ล้างทุก tx/visit/checkin ของวันนั้น}
                            {--all-dates : กับ scope demo — ล้าง demo ทุกวัน (ไม่จำกัด --date)}
                            {--execute : ลบจริง (ค่าเริ่มต้น dry-run)}';

    protected $description = 'ล้างข้อมูลหน้ารถปฏิบัติงาน / factory visit สำหรับรัน seeder ทดสอบใหม่';

    public function handle(FactoryVisitWorkflowCleaner $cleaner): int
    {
        if (! Schema::hasTable('tb_transaction')) {
            $this->error('ไม่พบตาราง tb_transaction');

            return self::FAILURE;
        }

        $scope = (string) $this->option('scope');
        if (! in_array($scope, ['demo', 'date'], true)) {
            $this->error('scope ต้องเป็น demo หรือ date');

            return self::FAILURE;
        }

        $allDates = (bool) $this->option('all-dates');
        $dateOpt = $this->option('date');
        $date = $allDates ? null : ($dateOpt !== null && $dateOpt !== '' ? (string) $dateOpt : now()->toDateString());

        if ($scope === 'date' && ($date === null || $date === '')) {
            $this->error('scope=date ต้องระบุ --date');

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $counts = $cleaner->preview($date, $scope);

        $this->newLine();
        $this->line($dryRun
            ? '<fg=yellow>โหมด DRY RUN</> — แสดงจำนวนที่จะลบเท่านั้น'
            : '<fg=red>โหมดลบจริง</> — ข้อมูลจะถูกลบถาวร');
        $this->line('scope: <info>'.$scope.'</info>');
        $this->line('date: <info>'.($date ?? 'ทุกวัน (demo)').'</info>');

        $this->table(
            ['รายการ', 'จำนวน'],
            [
                ['tb_transaction', $counts['transactions']],
                ['tb_transaction_dtl', $counts['transaction_details']],
                ['tb_transaction_worker', $counts['transaction_workers']],
                ['tb_factory_visit', $counts['factory_visits']],
                ['tb_factory_visit_transaction', $counts['factory_visit_transactions']],
                ['tb_checkin (car/seeder)', $counts['checkins']],
            ]
        );

        $total = $counts['transactions'] + $counts['factory_visits'] + $counts['checkins'];
        if ($total === 0) {
            $this->info('ไม่พบข้อมูลที่จะลบ');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->newLine();
            $this->info('ยังไม่มีการลบ (dry-run)');
            $this->line('รันใหม่พร้อม <comment>--execute</comment> เพื่อลบจริง');
            $this->line('ตัวอย่าง: <comment>php artisan factory-visits:clear-workflow --execute</comment>');

            return self::SUCCESS;
        }

        if (! $this->allowedToExecute($scope)) {
            $this->error('ลบจริงได้เฉพาะ APP_ENV=local หรือตั้ง FACTORY_VISIT_CLEAR=true ใน .env');

            return self::FAILURE;
        }

        if ($this->input->isInteractive()) {
            $label = $scope === 'date'
                ? "ลบข้อมูล workflow ทั้งหมดของวันที่ {$date}"
                : 'ลบข้อมูล demo factory visit (FV-DEMO- / seeder)';
            if (! $this->confirm("ยืนยัน{$label}? (ย้อนกลับไม่ได้)", false)) {
                $this->warn('ยกเลิก');

                return self::SUCCESS;
            }
        }

        $result = $cleaner->clear($date, $scope);

        $this->newLine();
        $this->info(sprintf(
            'ลบแล้ว: %d transactions, %d visits, %d checkins',
            $result['transactions'],
            $result['factory_visits'],
            $result['checkins'],
        ));
        $this->line('รัน seeder ใหม่: <comment>FACTORY_VISIT_DEMO_SEED=true php artisan db:seed --class=FactoryVisitDemoSeeder</comment>');

        return self::SUCCESS;
    }

    protected function allowedToExecute(string $scope): bool
    {
        if (filter_var(env('FACTORY_VISIT_CLEAR', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        return app()->environment('local');
    }
}
