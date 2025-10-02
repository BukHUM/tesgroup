<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearTransactionCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'transaction:clear-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear transaction-related cache for better performance';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Clearing transaction cache...');

        // Clear specific cache keys
        $cacheKeys = [
            'hospitals_active',
            'factories_active', 
            'waste_types_active',
            'users_active',
            'cars_active',
        ];

        foreach ($cacheKeys as $key) {
            Cache::forget($key);
            $this->line("Cleared cache: {$key}");
        }

        // Clear all cache if needed
        if ($this->option('all')) {
            Cache::flush();
            $this->info('Cleared all cache');
        }

        $this->info('Transaction cache cleared successfully!');
    }
}