<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TransactionPerformanceService;
use Illuminate\Support\Facades\DB;

class OptimizeTransactionDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'transaction:optimize-database {--analyze : Analyze database performance}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize transaction database tables and indexes for better performance';

    protected $performanceService;

    public function __construct(TransactionPerformanceService $performanceService)
    {
        parent::__construct();
        $this->performanceService = $performanceService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting transaction database optimization...');

        if ($this->option('analyze')) {
            $this->analyzePerformance();
        }

        // Optimize tables
        $this->info('Optimizing database tables...');
        $this->performanceService->optimizeTables();
        $this->info('✓ Tables optimized successfully');

        // Clear cache
        $this->info('Clearing transaction cache...');
        $this->performanceService->clearCache();
        $this->info('✓ Cache cleared successfully');

        // Update statistics
        $this->info('Updating table statistics...');
        $this->updateTableStatistics();
        $this->info('✓ Table statistics updated');

        $this->info('Database optimization completed successfully!');
    }

    /**
     * Analyze database performance
     */
    protected function analyzePerformance()
    {
        $this->info('Analyzing database performance...');

        $metrics = $this->performanceService->getPerformanceMetrics();

        // Display table sizes
        $this->info('Table Sizes:');
        $headers = ['Table', 'Size (MB)'];
        $rows = [];
        
        foreach ($metrics['table_sizes'] as $table) {
            $rows[] = [$table->table_name, $table->size_mb];
        }
        
        $this->table($headers, $rows);

        // Display index usage
        $this->info('Index Usage:');
        $headers = ['Table', 'Index', 'Cardinality'];
        $rows = [];
        
        foreach ($metrics['index_usage'] as $index) {
            $rows[] = [$index->table_name, $index->index_name, $index->cardinality];
        }
        
        $this->table($headers, $rows);

        // Performance recommendations
        $this->info('Performance Recommendations:');
        $this->line('1. Ensure all indexes are being used effectively');
        $this->line('2. Consider partitioning large tables if needed');
        $this->line('3. Monitor query execution plans regularly');
        $this->line('4. Use EXPLAIN to analyze slow queries');
    }

    /**
     * Update table statistics
     */
    protected function updateTableStatistics()
    {
        $tables = ['tb_transaction', 'tb_transaction_dtl', 'tb_transaction_sign'];
        
        foreach ($tables as $table) {
            DB::statement("ANALYZE TABLE {$table}");
        }
    }
}