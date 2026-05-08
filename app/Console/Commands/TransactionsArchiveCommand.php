<?php

namespace App\Console\Commands;

use App\Services\TransactionArchiveService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class TransactionsArchiveCommand extends Command
{
    protected $signature = 'transactions:archive
                            {--months= : Archive rows with doc_date before today minus N months}
                            {--years= : Archive rows with doc_date before today minus N years}
                            {--before= : Cutoff date (Y-m-d); rows with doc_date < this are archived}
                            {--batch=120 : Rows per transaction batch}
                            {--force : Run without confirmation}';

    protected $description = 'Move old completed transactions to archive tables (see TransactionArchiveService)';

    public function handle(TransactionArchiveService $service): int
    {
        $cutoff = $this->resolveCutoff();
        if (! $cutoff) {
            $this->error('Specify one of: --months=, --years=, or --before=YYYY-MM-DD');

            return self::FAILURE;
        }

        $count = $service->countCandidates($cutoff);
        if ($count === 0) {
            $this->info('No matching transactions to archive (cutoff '.$cutoff->toDateString().').');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Archive {$count} completed transaction(s) with doc_date before {$cutoff->toDateString()}?", true)) {
            return self::SUCCESS;
        }

        $batch = max(1, (int) $this->option('batch'));
        $result = $service->archiveBefore($cutoff, $batch);

        $this->info("Archived {$result['moved_transactions']} header row(s) in {$result['batches']} batch(es).");

        return self::SUCCESS;
    }

    private function resolveCutoff(): ?Carbon
    {
        if ($this->option('before')) {
            return Carbon::parse($this->option('before'))->startOfDay();
        }
        if ($this->option('years') !== null) {
            $y = (float) $this->option('years');

            return now()->subYears((int) $y)->startOfDay();
        }
        if ($this->option('months') !== null) {
            $m = (float) $this->option('months');

            return now()->subMonths((int) $m)->startOfDay();
        }

        return null;
    }
}
