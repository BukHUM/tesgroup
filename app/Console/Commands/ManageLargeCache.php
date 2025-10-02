<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use App\Models\Hospital;

class ManageLargeCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:manage-large {action=check}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage large cache entries to prevent MySQL packet size issues';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');

        switch ($action) {
            case 'check':
                $this->checkCacheSize();
                break;
            case 'clear':
                $this->clearLargeCache();
                break;
            case 'optimize':
                $this->optimizeCache();
                break;
            default:
                $this->error('Invalid action. Use: check, clear, or optimize');
                return 1;
        }

        return 0;
    }

    /**
     * Check cache size for large entries
     */
    private function checkCacheSize()
    {
        $this->info('Checking cache sizes...');

        $cacheKeys = [
            'hospitals_active',
            'factories_active',
            'waste_types_active',
            'users_active',
            'cars_active',
        ];

        foreach ($cacheKeys as $key) {
            $data = Cache::get($key);
            if ($data) {
                $size = strlen(serialize($data));
                $sizeFormatted = $this->formatBytes($size);
                $this->line("Cache '{$key}': {$sizeFormatted}");
                
                if ($size > 16777216) { // 16MB
                    $this->warn("  ⚠️  Large cache entry detected!");
                }
            } else {
                $this->line("Cache '{$key}': Not cached");
            }
        }
    }

    /**
     * Clear large cache entries
     */
    private function clearLargeCache()
    {
        $this->info('Clearing large cache entries...');

        $cacheKeys = [
            'hospitals_active',
            'factories_active',
            'waste_types_active',
            'users_active',
            'cars_active',
        ];

        foreach ($cacheKeys as $key) {
            Cache::forget($key);
            $this->line("Cleared: {$key}");
        }

        $this->info('Large cache entries cleared successfully!');
    }

    /**
     * Optimize cache by storing minimal data
     */
    private function optimizeCache()
    {
        $this->info('Optimizing cache entries...');

        // Optimize hospitals cache
        $hospitals = Hospital::active()
            ->select('id', 'hospital_name')
            ->orderBy('hospital_name', 'asc')
            ->get()
            ->map(function($hospital) {
                return [
                    'id' => $hospital->id,
                    'hospital_name' => $hospital->hospital_name
                ];
            });

        Cache::put('hospitals_active', $hospitals, 300);
        $this->line('Optimized hospitals cache');

        $this->info('Cache optimization completed!');
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }
}
