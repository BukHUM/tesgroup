<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ClearVehiclesCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vehicles:clear-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear vehicles related cache';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        cache()->forget('vehicles_stats');
        cache()->forget('factories_list');
        cache()->forget('dashboard_stats_' . now()->format('Y-m-d-H'));
        cache()->forget('dashboard_activities');
        cache()->forget('dashboard_alerts');
        
        $this->info('Vehicles and Dashboard cache cleared successfully!');
        
        return 0;
    }
}