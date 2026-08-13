<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DatabaseQueryLogging
{
    /** SQL ซ้ำ 2 ครั้ง รวมไม่กี่ ms ไม่ถือเป็น N+1 */
    public const DUPLICATE_WARN_MIN_COUNT = 3;

    public const DUPLICATE_WARN_MIN_MS = 10.0;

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
        // Enable in local/dev via APP_DEBUG=true or DB_QUERY_LOGGING_ENABLED=true.
        if (!config('app.debug') && !env('DB_QUERY_LOGGING_ENABLED', false)) {
            return $next($request);
        }

        $slowQueries = [];
        $queryHashes = [];
        $queryStats = [
            'total_queries' => 0,
            'total_time' => 0,
            'slow_queries' => 0,
            'duplicate_queries' => 0,
            'queries_by_table' => [],
            'queries_by_type' => [],
        ];

        // Listen to queries executed during this request without storing full query logs.
        DB::listen(function ($query) use (&$slowQueries, &$queryHashes, &$queryStats, $request) {
            $queryStats['total_queries']++;
            $queryStats['total_time'] += $query->time;

            $sql = $query->sql;

            // Slow query threshold (ms)
            if ($query->time > 100) {
                $slowQueries[] = [
                    'sql' => $sql,
                    'bindings' => $query->bindings,
                    'time' => $query->time,
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'user_id' => auth()->id(),
                    'timestamp' => now()->format('Y-m-d H:i:s'),
                ];
                $queryStats['slow_queries']++;
            }

            // Duplicate tracking (by normalized SQL)
            $hash = md5($sql);
            if (!isset($queryHashes[$hash])) {
                $queryHashes[$hash] = [
                    'sql' => $sql,
                    'count' => 0,
                    'total_time' => 0,
                ];
            }
            $queryHashes[$hash]['count']++;
            $queryHashes[$hash]['total_time'] += $query->time;

            // Analyze structure for stats
            $this->analyzeQueryStructure(['query' => $sql, 'time' => $query->time], $queryStats);
        });
        
        // Process the request
        $response = $next($request);

        // Derive duplicates summary
        $duplicateQueries = [];
        foreach ($queryHashes as $data) {
            if ($data['count'] > 1) {
                $duplicateQueries[] = [
                    'sql' => $data['sql'],
                    'count' => $data['count'],
                    'total_time' => $data['total_time'],
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'user_id' => auth()->id(),
                    'timestamp' => now()->format('Y-m-d H:i:s'),
                ];
                $queryStats['duplicate_queries']++;
            }
        }

        if (!empty($slowQueries)) {
            Log::warning('Slow queries detected', [
                'request_url' => $request->fullUrl(),
                'request_method' => $request->method(),
                'user_id' => auth()->id(),
                'slow_queries' => $slowQueries,
            ]);
            $this->storeSlowQueries($slowQueries);
        }

        if (!empty($duplicateQueries)) {
            $duplicateQueries = array_values(array_filter(
                $duplicateQueries,
                fn (array $row): bool => ! $this->isIgnorableDuplicateQuery($row['sql'] ?? '')
                    && $this->isActionableDuplicate($row),
            ));
        }

        if (!empty($duplicateQueries)) {
            Log::warning('Duplicate queries detected', [
                'request_url' => $request->fullUrl(),
                'request_method' => $request->method(),
                'user_id' => auth()->id(),
                'duplicate_queries' => $duplicateQueries,
            ]);
        }

        $this->storeQueryStats($queryStats, $request);
        
        return $response;
    }

    /**
     * Analyze query structure
     */
    private function analyzeQueryStructure(array $query, array &$queryStats)
    {
        $sql = strtoupper(trim($query['query']));
        
        // Determine query type
        $queryType = 'SELECT';
        if (strpos($sql, 'INSERT') === 0) {
            $queryType = 'INSERT';
        } elseif (strpos($sql, 'UPDATE') === 0) {
            $queryType = 'UPDATE';
        } elseif (strpos($sql, 'DELETE') === 0) {
            $queryType = 'DELETE';
        } elseif (strpos($sql, 'CREATE') === 0) {
            $queryType = 'CREATE';
        } elseif (strpos($sql, 'ALTER') === 0) {
            $queryType = 'ALTER';
        } elseif (strpos($sql, 'DROP') === 0) {
            $queryType = 'DROP';
        }
        
        // Count by query type
        if (!isset($queryStats['queries_by_type'][$queryType])) {
            $queryStats['queries_by_type'][$queryType] = 0;
        }
        $queryStats['queries_by_type'][$queryType]++;
        
        // Extract table names
        $tables = $this->extractTableNames($sql);
        foreach ($tables as $table) {
            if (!isset($queryStats['queries_by_table'][$table])) {
                $queryStats['queries_by_table'][$table] = 0;
            }
            $queryStats['queries_by_table'][$table]++;
        }
    }

    /**
     * Extract table names from SQL query
     */
    private function extractTableNames(string $sql)
    {
        $tables = [];
        
        // Common patterns for table names
        $patterns = [
            '/FROM\s+`?(\w+)`?/i',
            '/JOIN\s+`?(\w+)`?/i',
            '/INTO\s+`?(\w+)`?/i',
            '/UPDATE\s+`?(\w+)`?/i',
            '/TABLE\s+`?(\w+)`?/i',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $sql, $matches)) {
                foreach ($matches[1] as $table) {
                    if (!in_array($table, $tables)) {
                        $tables[] = $table;
                    }
                }
            }
        }
        
        return $tables;
    }

    /**
     * Store query statistics
     */
    private function storeQueryStats(array $stats, Request $request)
    {
        try {
            $key = 'query_stats_' . date('Y-m-d-H');
            
            // Get existing stats for this hour
            $existingStats = Cache::get($key, [
                'total_requests' => 0,
                'total_queries' => 0,
                'total_time' => 0,
                'slow_queries' => 0,
                'duplicate_queries' => 0,
                'queries_by_table' => [],
                'queries_by_type' => [],
                'endpoints' => [],
            ]);
            
            // Update stats
            $existingStats['total_requests']++;
            $existingStats['total_queries'] += $stats['total_queries'];
            $existingStats['total_time'] += $stats['total_time'];
            $existingStats['slow_queries'] += $stats['slow_queries'];
            $existingStats['duplicate_queries'] += $stats['duplicate_queries'];
            
            // Merge table stats
            foreach ($stats['queries_by_table'] as $table => $count) {
                if (!isset($existingStats['queries_by_table'][$table])) {
                    $existingStats['queries_by_table'][$table] = 0;
                }
                $existingStats['queries_by_table'][$table] += $count;
            }
            
            // Merge query type stats
            foreach ($stats['queries_by_type'] as $type => $count) {
                if (!isset($existingStats['queries_by_type'][$type])) {
                    $existingStats['queries_by_type'][$type] = 0;
                }
                $existingStats['queries_by_type'][$type] += $count;
            }
            
            // Track endpoints
            $endpoint = $request->method() . ' ' . parse_url($request->fullUrl(), PHP_URL_PATH);
            if (!isset($existingStats['endpoints'][$endpoint])) {
                $existingStats['endpoints'][$endpoint] = [
                    'requests' => 0,
                    'queries' => 0,
                    'avg_queries_per_request' => 0,
                ];
            }
            $existingStats['endpoints'][$endpoint]['requests']++;
            $existingStats['endpoints'][$endpoint]['queries'] += $stats['total_queries'];
            $existingStats['endpoints'][$endpoint]['avg_queries_per_request'] = 
                round($existingStats['endpoints'][$endpoint]['queries'] / $existingStats['endpoints'][$endpoint]['requests'], 2);
            
            // Store updated stats (cache for 2 hours)
            Cache::put($key, $existingStats, 7200);
            
        } catch (\Exception $e) {
            Log::error('Failed to store query statistics: ' . $e->getMessage());
        }
    }

    /**
     * Store slow queries for dashboard
     */
    private function storeSlowQueries(array $slowQueries)
    {
        try {
            $key = 'slow_queries_recent';
            $recentSlowQueries = Cache::get($key, []);
            
            // Add new slow queries
            foreach ($slowQueries as $query) {
                array_unshift($recentSlowQueries, $query);
            }
            
            // Keep only last 50 slow queries
            $recentSlowQueries = array_slice($recentSlowQueries, 0, 50);
            
            // Store updated list (cache for 1 hour)
            Cache::put($key, $recentSlowQueries, 3600);
            
        } catch (\Exception $e) {
            Log::error('Failed to store slow queries: ' . $e->getMessage());
        }
    }

    /**
     * ข้าม duplicate ที่ไม่ใช่ N+1: คำสั่งเขียนหลายแถว และ cache driver = database
     */
    private function isIgnorableDuplicateQuery(string $sql): bool
    {
        $normalized = strtolower(preg_replace('/\s+/', ' ', trim($sql)) ?? '');

        if (preg_match('/^(insert|update|delete|replace)\b/', $normalized) === 1) {
            return true;
        }

        if (config('cache.default') !== 'database') {
            return false;
        }

        return str_contains($normalized, ' from `cache` ')
            || str_contains($normalized, ' from cache ')
            || str_contains($normalized, ' into `cache` ')
            || str_contains($normalized, ' into cache ');
    }

    /**
     * @param  array{count?: int|float, total_time?: int|float}  $row
     */
    private function isActionableDuplicate(array $row): bool
    {
        $count = (int) ($row['count'] ?? 0);
        $totalTime = (float) ($row['total_time'] ?? 0);

        return $count >= self::DUPLICATE_WARN_MIN_COUNT
            || $totalTime >= self::DUPLICATE_WARN_MIN_MS;
    }
}
