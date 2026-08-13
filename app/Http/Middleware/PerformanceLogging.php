<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PerformanceLogging
{
    /** หน้า Laravel ปกติมี auth + sidebar + ข้อมูลหน้า ~15–40 queries */
    public const HIGH_QUERY_WARNING = 50;

    public const HIGH_QUERY_CRITICAL = 80;

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Avoid adding overhead unless explicitly enabled.
        // Enable in local/dev via APP_DEBUG=true or PERF_LOGGING_ENABLED=true.
        if (!config('app.debug') && !env('PERF_LOGGING_ENABLED', false)) {
            return $next($request);
        }

        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);
        
        // Log request details
        $requestData = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => auth()->id(),
            'timestamp' => now()->format('Y-m-d H:i:s'),
        ];

        // Count executed queries for this request (without query log).
        $queriesExecuted = 0;
        $listener = function () use (&$queriesExecuted) {
            $queriesExecuted++;
        };
        DB::listen($listener);
        
        // Process the request
        $response = $next($request);
        
        // Calculate performance metrics
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        
        $responseTime = round(($endTime - $startTime) * 1000, 2); // Convert to milliseconds
        $memoryUsed = $endMemory - $startMemory;
        
        // Prepare performance data
        $performanceData = array_merge($requestData, [
            'response_time_ms' => $responseTime,
            'memory_used_bytes' => $memoryUsed,
            'memory_used_mb' => round($memoryUsed / 1024 / 1024, 2),
            'queries_executed' => $queriesExecuted,
            'status_code' => $response->getStatusCode(),
            'response_size_bytes' => strlen($response->getContent()),
        ]);

        // Log performance data
        $this->logPerformance($performanceData);
        
        // Store metrics for dashboard
        $this->storeMetrics($performanceData);
        
        // Check for slow requests and log warnings
        if ($responseTime > 2000) { // More than 2 seconds
            Log::warning('Slow request detected', $performanceData);
        }
        
        // Check for high memory usage
        if ($memoryUsed > 50 * 1024 * 1024) { // More than 50MB
            Log::warning('High memory usage detected', $performanceData);
        }
        
        // Check for too many queries (หน้า list/dashboard ปกติอยู่ที่ 20–40)
        if ($queriesExecuted > self::HIGH_QUERY_WARNING) {
            Log::warning('High query count detected', $performanceData);
        }

        return $response;
    }

    /**
     * Log performance data
     */
    private function logPerformance(array $data)
    {
        // Log to performance log file
        Log::channel('performance')->info('Request Performance', $data);
        
        // Also log to main log for critical issues
        if ($data['response_time_ms'] > 5000 || $data['queries_executed'] > self::HIGH_QUERY_CRITICAL) {
            Log::error('Critical performance issue', $data);
        }
    }

    /**
     * Store metrics for dashboard
     */
    private function storeMetrics(array $data)
    {
        try {
            $key = 'performance_metrics_' . date('Y-m-d-H');
            
            // Get existing metrics for this hour
            $existingMetrics = Cache::get($key, [
                'total_requests' => 0,
                'total_response_time' => 0,
                'total_memory_used' => 0,
                'total_queries' => 0,
                'slow_requests' => 0,
                'high_memory_requests' => 0,
                'high_query_requests' => 0,
                'status_codes' => [],
                'endpoints' => [],
            ]);
            
            // Update metrics
            $existingMetrics['total_requests']++;
            $existingMetrics['total_response_time'] += $data['response_time_ms'];
            $existingMetrics['total_memory_used'] += $data['memory_used_bytes'];
            $existingMetrics['total_queries'] += $data['queries_executed'];
            
            // Count slow requests
            if ($data['response_time_ms'] > 2000) {
                $existingMetrics['slow_requests']++;
            }
            
            // Count high memory requests
            if ($data['memory_used_bytes'] > 50 * 1024 * 1024) {
                $existingMetrics['high_memory_requests']++;
            }
            
            // Count high query requests
            if ($data['queries_executed'] > self::HIGH_QUERY_WARNING) {
                $existingMetrics['high_query_requests']++;
            }
            
            // Track status codes
            $statusCode = $data['status_code'];
            if (!isset($existingMetrics['status_codes'][$statusCode])) {
                $existingMetrics['status_codes'][$statusCode] = 0;
            }
            $existingMetrics['status_codes'][$statusCode]++;
            
            // Track endpoints
            $endpoint = $data['method'] . ' ' . parse_url($data['url'], PHP_URL_PATH);
            if (!isset($existingMetrics['endpoints'][$endpoint])) {
                $existingMetrics['endpoints'][$endpoint] = [
                    'count' => 0,
                    'total_time' => 0,
                    'avg_time' => 0,
                ];
            }
            $existingMetrics['endpoints'][$endpoint]['count']++;
            $existingMetrics['endpoints'][$endpoint]['total_time'] += $data['response_time_ms'];
            $existingMetrics['endpoints'][$endpoint]['avg_time'] = 
                round($existingMetrics['endpoints'][$endpoint]['total_time'] / $existingMetrics['endpoints'][$endpoint]['count'], 2);
            
            // Store updated metrics (cache for 2 hours)
            Cache::put($key, $existingMetrics, 7200);
            
            // Store recent requests (last 100)
            $recentKey = 'recent_requests';
            $recentRequests = Cache::get($recentKey, []);
            array_unshift($recentRequests, $data);
            $recentRequests = array_slice($recentRequests, 0, 100);
            Cache::put($recentKey, $recentRequests, 3600);
            
        } catch (\Exception $e) {
            Log::error('Failed to store performance metrics: ' . $e->getMessage());
        }
    }

}
