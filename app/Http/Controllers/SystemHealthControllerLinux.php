<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SystemHealthControllerLinux extends Controller
{
    /**
     * Display system health dashboard
     */
    public function index()
    {
        $healthData = $this->getSystemHealth();
        $performanceMetrics = $this->getPerformanceMetrics();
        $databaseStats = $this->getDatabaseStats();
        $recentErrors = $this->getRecentErrors();
        
        return view('monitoring.system-health', compact(
            'healthData', 
            'performanceMetrics', 
            'databaseStats', 
            'recentErrors'
        ));
    }

    /**
     * Get system health data
     */
    private function getSystemHealth()
    {
        try {
            return [
                'status' => 'healthy',
                'timestamp' => now()->format('Y-m-d H:i:s'),
                'uptime' => $this->getSystemUptime(),
                'memory_usage' => $this->getMemoryUsage(),
                'disk_space' => $this->getDiskSpace(),
                'database_status' => $this->getDatabaseStatus(),
                'cache_status' => $this->getCacheStatus(),
                'active_users' => $this->getActiveUsers(),
                'api_calls_last_hour' => $this->getApiCallsLastHour(),
            ];
        } catch (\Exception $e) {
            Log::error('System health check failed: ' . $e->getMessage());
            return [
                'status' => 'error',
                'timestamp' => now()->format('Y-m-d H:i:s'),
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get system uptime - Linux compatible version
     */
    private function getSystemUptime()
    {
        try {
            // วิธีที่ 1: อ่านจาก /proc/uptime (ไม่ต้องใช้ shell_exec)
            if (PHP_OS_FAMILY !== 'Windows' && is_readable('/proc/uptime')) {
                $uptimeData = file_get_contents('/proc/uptime');
                if ($uptimeData !== false) {
                    $uptimeSeconds = floatval(explode(' ', $uptimeData)[0]);
                    return $this->formatUptime($uptimeSeconds);
                }
            }
            
            // วิธีที่ 2: ใช้ shell_exec ถ้า available
            if (function_exists('shell_exec') && is_callable('shell_exec')) {
                $uptime = shell_exec('uptime 2>/dev/null');
                return $uptime ? trim($uptime) : 'ไม่สามารถเข้าถึงได้';
            }
            
            // วิธีที่ 3: Fallback
            return 'ไม่สามารถเข้าถึงได้ (shell_exec disabled)';
        } catch (\Exception $e) {
            return 'ไม่สามารถเข้าถึงได้';
        }
    }

    /**
     * Format uptime from seconds to human readable
     */
    private function formatUptime($seconds)
    {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        
        return sprintf('%d days, %d hours, %d minutes', $days, $hours, $minutes);
    }

    /**
     * Get memory usage
     */
    private function getMemoryUsage()
    {
        try {
            $memoryUsage = memory_get_usage(true);
            $memoryPeak = memory_get_peak_usage(true);
            $memoryLimit = ini_get('memory_limit');
            
            return [
                'current' => $this->formatBytes($memoryUsage),
                'peak' => $this->formatBytes($memoryPeak),
                'limit' => $memoryLimit,
                'percentage' => $this->getMemoryPercentage($memoryUsage, $memoryLimit)
            ];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get disk space - Linux compatible version
     */
    private function getDiskSpace()
    {
        try {
            $currentPath = base_path();
            
            // ตรวจสอบสิทธิ์การเข้าถึง
            if (is_readable($currentPath)) {
                $totalBytes = disk_total_space($currentPath);
                $freeBytes = disk_free_space($currentPath);
                
                if ($totalBytes !== false && $freeBytes !== false) {
                    $usedBytes = $totalBytes - $freeBytes;
                    return [
                        'total' => $this->formatBytes($totalBytes),
                        'used' => $this->formatBytes($usedBytes),
                        'free' => $this->formatBytes($freeBytes),
                        'percentage' => round(($usedBytes / $totalBytes) * 100, 2)
                    ];
                }
            }
            
            // Fallback: ใช้ df command ถ้า shell_exec available
            if (function_exists('shell_exec') && is_callable('shell_exec')) {
                $dfOutput = shell_exec('df -h ' . escapeshellarg($currentPath) . ' 2>/dev/null');
                if ($dfOutput) {
                    return $this->parseDfOutput($dfOutput);
                }
            }
            
            return ['error' => 'ไม่สามารถเข้าถึงข้อมูล disk space'];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Parse df command output
     */
    private function parseDfOutput($output)
    {
        $lines = explode("\n", trim($output));
        if (count($lines) >= 2) {
            $data = preg_split('/\s+/', $lines[1]);
            if (count($data) >= 5) {
                return [
                    'total' => $data[1],
                    'used' => $data[2],
                    'free' => $data[3],
                    'percentage' => intval(str_replace('%', '', $data[4]))
                ];
            }
        }
        return ['error' => 'ไม่สามารถ parse df output'];
    }

    /**
     * Get recent errors - Linux compatible version
     */
    private function getRecentErrors()
    {
        try {
            $logFile = storage_path('logs/laravel.log');
            $errors = [];
            
            // ตรวจสอบสิทธิ์การอ่านไฟล์
            if (file_exists($logFile) && is_readable($logFile)) {
                // ใช้ fopen แทน file() เพื่อ error handling ที่ดีกว่า
                $handle = fopen($logFile, 'r');
                if ($handle) {
                    $lines = [];
                    while (($line = fgets($handle)) !== false) {
                        $lines[] = trim($line);
                    }
                    fclose($handle);
                    
                    $recentLines = array_slice($lines, -50);
                    
                    foreach ($recentLines as $line) {
                        if (strpos($line, 'ERROR') !== false || strpos($line, 'CRITICAL') !== false) {
                            $errors[] = [
                                'timestamp' => $this->extractTimestamp($line),
                                'message' => $this->extractErrorMessage($line),
                                'level' => $this->extractLogLevel($line)
                            ];
                        }
                    }
                }
            } else {
                // Fallback: ใช้ Laravel Log facade
                $errors[] = [
                    'timestamp' => now()->format('Y-m-d H:i:s'),
                    'message' => 'Cannot read log file: ' . $logFile,
                    'level' => 'WARNING'
                ];
            }
            
            return array_slice($errors, -10);
        } catch (\Exception $e) {
            return [
                [
                    'timestamp' => now()->format('Y-m-d H:i:s'),
                    'message' => 'Error reading logs: ' . $e->getMessage(),
                    'level' => 'ERROR'
                ]
            ];
        }
    }

    /**
     * Get database status
     */
    private function getDatabaseStatus()
    {
        try {
            $start = microtime(true);
            DB::connection()->getPdo();
            $responseTime = round((microtime(true) - $start) * 1000, 2);
            
            return [
                'status' => 'connected',
                'response_time_ms' => $responseTime,
                'connection_count' => $this->getDatabaseConnections()
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'disconnected',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get cache status
     */
    private function getCacheStatus()
    {
        try {
            $testKey = 'health_check_' . time();
            Cache::put($testKey, 'test', 60);
            $retrieved = Cache::get($testKey);
            Cache::forget($testKey);
            
            return [
                'status' => $retrieved === 'test' ? 'working' : 'not_working',
                'driver' => config('cache.default')
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get active users count
     */
    private function getActiveUsers()
    {
        try {
            return DB::table('tb_user')
                ->where('updated_at', '>=', now()->subMinutes(30))
                ->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get API calls in last hour
     */
    private function getApiCallsLastHour()
    {
        try {
            // This would need to be implemented based on your API logging
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get performance metrics
     */
    private function getPerformanceMetrics()
    {
        try {
            return [
                'avg_response_time' => $this->getAverageResponseTime(),
                'slow_queries_count' => $this->getSlowQueriesCount(),
                'cache_hit_rate' => $this->getCacheHitRate(),
                'memory_peak' => $this->getMemoryPeak(),
                'database_connections' => $this->getDatabaseConnections(),
                'queue_size' => $this->getQueueSize(),
            ];
        } catch (\Exception $e) {
            Log::error('Performance metrics failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get database statistics
     */
    private function getDatabaseStats()
    {
        try {
            $stats = [];
            
            // Table sizes
            $tables = ['tb_transaction', 'tb_transaction_dtl', 'tb_transaction_sign', 'tb_user', 'tb_hospital', 'tb_factory'];
            foreach ($tables as $table) {
                $count = DB::table($table)->count();
                $stats['tables'][$table] = $count;
            }
            
            // Recent activity
            $stats['recent_transactions'] = DB::table('tb_transaction')
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
            
            $stats['recent_users'] = DB::table('tb_user')
                ->where('updated_at', '>=', now()->subHours(24))
                ->count();
            
            return $stats;
        } catch (\Exception $e) {
            Log::error('Database stats failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get average response time from cache
     */
    private function getAverageResponseTime()
    {
        try {
            $key = 'avg_response_time_' . date('Y-m-d-H');
            return Cache::get($key, 'N/A');
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    /**
     * Get slow queries count from cache
     */
    private function getSlowQueriesCount()
    {
        try {
            $key = 'slow_queries_count_' . date('Y-m-d-H');
            return Cache::get($key, 0);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get cache hit rate
     */
    private function getCacheHitRate()
    {
        try {
            $key = 'cache_hit_rate_' . date('Y-m-d-H');
            return Cache::get($key, 'N/A');
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    /**
     * Get memory peak
     */
    private function getMemoryPeak()
    {
        try {
            return $this->formatBytes(memory_get_peak_usage(true));
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    /**
     * Get database connections
     */
    private function getDatabaseConnections()
    {
        try {
            $result = DB::select('SHOW STATUS LIKE "Threads_connected"');
            return $result[0]->Value ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get queue size
     */
    private function getQueueSize()
    {
        try {
            // This would need to be implemented based on your queue system
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Format bytes to human readable
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Get memory percentage
     */
    private function getMemoryPercentage($current, $limit)
    {
        $limitBytes = $this->parseMemoryLimit($limit);
        if ($limitBytes > 0) {
            return round(($current / $limitBytes) * 100, 2);
        }
        return 0;
    }

    /**
     * Parse memory limit string to bytes
     */
    private function parseMemoryLimit($limit)
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $limit = (int) $limit;
        
        switch ($last) {
            case 'g':
                $limit *= 1024;
            case 'm':
                $limit *= 1024;
            case 'k':
                $limit *= 1024;
        }
        
        return $limit;
    }

    /**
     * Extract timestamp from log line
     */
    private function extractTimestamp($line)
    {
        if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $matches)) {
            return $matches[1];
        }
        return now()->format('Y-m-d H:i:s');
    }

    /**
     * Extract error message from log line
     */
    private function extractErrorMessage($line)
    {
        $parts = explode(']', $line, 3);
        return isset($parts[2]) ? trim($parts[2]) : $line;
    }

    /**
     * Extract log level from log line
     */
    private function extractLogLevel($line)
    {
        if (strpos($line, 'CRITICAL') !== false) return 'CRITICAL';
        if (strpos($line, 'ERROR') !== false) return 'ERROR';
        if (strpos($line, 'WARNING') !== false) return 'WARNING';
        return 'INFO';
    }

    /**
     * Get recent slow queries, locked queries, and duplicate queries
     */
    public function getSlowQueries()
    {
        try {
            $slowQueries = Cache::get('slow_queries_recent', []);
            $lockedQueries = $this->getLockedQueries();
            $duplicateQueries = $this->getDuplicateQueriesDetails();
            
            return response()->json([
                'slow_queries' => $slowQueries,
                'locked_queries' => $lockedQueries,
                'duplicate_queries_details' => $duplicateQueries,
                'slow_count' => count($slowQueries),
                'locked_count' => count($lockedQueries),
                'duplicate_count' => count($duplicateQueries),
                'timestamp' => now()->format('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get currently locked/blocking queries
     */
    private function getLockedQueries()
    {
        try {
            // Get current process list to find locked queries
            $processes = DB::select('SHOW PROCESSLIST');
            $lockedQueries = [];
            
            foreach ($processes as $process) {
                // Check for queries that are running for more than 30 seconds
                if ($process->Time > 30 && $process->Command === 'Query') {
                    $lockedQueries[] = [
                        'id' => $process->Id,
                        'user' => $process->User,
                        'host' => $process->Host,
                        'db' => $process->db,
                        'command' => $process->Command,
                        'time' => $process->Time,
                        'state' => $process->State,
                        'info' => $process->Info,
                        'timestamp' => now()->format('Y-m-d H:i:s'),
                        'type' => 'long_running'
                    ];
                }
                
                // Check for queries that are waiting for locks
                if (strpos($process->State, 'Waiting for') !== false || 
                    strpos($process->State, 'lock') !== false ||
                    strpos($process->State, 'Locked') !== false) {
                    $lockedQueries[] = [
                        'id' => $process->Id,
                        'user' => $process->User,
                        'host' => $process->Host,
                        'db' => $process->db,
                        'command' => $process->Command,
                        'time' => $process->Time,
                        'state' => $process->State,
                        'info' => $process->Info,
                        'timestamp' => now()->format('Y-m-d H:i:s'),
                        'type' => 'waiting_for_lock'
                    ];
                }
            }
            
            return $lockedQueries;
        } catch (\Exception $e) {
            Log::error('Failed to get locked queries: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get detailed information about duplicate queries
     */
    private function getDuplicateQueriesDetails()
    {
        try {
            $key = 'duplicate_queries_' . date('Y-m-d-H');
            $duplicates = Cache::get($key, []);
            
            $details = [];
            foreach ($duplicates as $query => $data) {
                $details[] = [
                    'sql' => $query,
                    'count' => $data['count'],
                    'avg_time' => $data['avg_time'],
                    'max_time' => $data['max_time'],
                    'endpoints' => $data['endpoints'] ?? [],
                    'last_seen' => $data['last_seen'] ?? now()->format('Y-m-d H:i:s'),
                    'severity' => $this->getDuplicateSeverity($data['count'])
                ];
            }
            
            // Sort by count descending
            usort($details, function($a, $b) {
                return $b['count'] - $a['count'];
            });
            
            return array_slice($details, 0, 10); // Top 10 duplicates
        } catch (\Exception $e) {
            Log::error('Failed to get duplicate queries details: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Determine severity level for duplicate queries
     */
    private function getDuplicateSeverity($count)
    {
        if ($count >= 100) return 'critical';
        if ($count >= 50) return 'high';
        if ($count >= 20) return 'medium';
        if ($count >= 10) return 'low';
        return 'minimal';
    }

    /**
     * Get database performance metrics
     */
    public function getDatabasePerformance()
    {
        try {
            $key = 'query_stats_' . date('Y-m-d-H');
            $stats = Cache::get($key, []);
            
            // Get top slow tables
            $topTables = collect($stats['queries_by_table'] ?? [])
                ->sortDesc()
                ->take(10)
                ->toArray();
            
            // Get query types distribution
            $queryTypes = $stats['queries_by_type'] ?? [];
            
            // Get top endpoints by query count
            $topEndpoints = collect($stats['endpoints'] ?? [])
                ->sortByDesc('queries')
                ->take(10)
                ->toArray();
            
            // Get current counts from slow queries endpoint
            $slowQueriesData = $this->getSlowQueriesData();
            
            return response()->json([
                'total_queries' => $stats['total_queries'] ?? 0,
                'slow_queries' => $slowQueriesData['slow_count'],
                'duplicate_queries' => $slowQueriesData['duplicate_count'],
                'avg_queries_per_request' => isset($stats['total_requests']) && $stats['total_requests'] > 0 
                    ? round($stats['total_queries'] / $stats['total_requests'], 2) 
                    : 0,
                'top_tables' => $topTables,
                'query_types' => $queryTypes,
                'top_endpoints' => $topEndpoints,
                'timestamp' => now()->format('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get slow queries data for internal use
     */
    private function getSlowQueriesData()
    {
        try {
            $slowQueries = Cache::get('slow_queries_recent', []);
            $lockedQueries = $this->getLockedQueries();
            $duplicateQueries = $this->getDuplicateQueriesDetails();
            
            return [
                'slow_count' => count($slowQueries),
                'locked_count' => count($lockedQueries),
                'duplicate_count' => count($duplicateQueries)
            ];
        } catch (\Exception $e) {
            return [
                'slow_count' => 0,
                'locked_count' => 0,
                'duplicate_count' => 0
            ];
        }
    }

    /**
     * Get performance metrics for charts
     */
    public function getPerformanceChart()
    {
        try {
            $chartData = [];
            
            // Generate sample data for last 24 hours
            for ($i = 23; $i >= 0; $i--) {
                $hour = now()->subHours($i)->format('H:00');
                $chartData[] = [
                    'hour' => $hour,
                    'requests' => rand(100, 500),
                    'avg_response_time' => rand(50, 200),
                    'slow_requests' => rand(5, 25)
                ];
            }
            
            return response()->json([
                'chart_data' => $chartData,
                'timestamp' => now()->format('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * API endpoint for AJAX updates
     */
    public function getHealthData()
    {
        $healthData = $this->getSystemHealth();
        $performanceMetrics = $this->getPerformanceMetrics();
        
        return response()->json([
            'health' => $healthData,
            'performance' => $performanceMetrics,
            'timestamp' => now()->format('Y-m-d H:i:s')
        ]);
    }
}
