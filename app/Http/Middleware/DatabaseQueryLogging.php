<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DatabaseQueryLogging
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Enable query logging
        DB::enableQueryLog();
        
        // Process the request
        $response = $next($request);
        
        // Get executed queries
        $queries = DB::getQueryLog();
        
        // Analyze queries
        $this->analyzeQueries($queries, $request);
        
        return $response;
    }

    /**
     * Analyze executed queries
     */
    private function analyzeQueries(array $queries, Request $request)
    {
        $slowQueries = [];
        $duplicateQueries = [];
        $queryStats = [
            'total_queries' => count($queries),
            'total_time' => 0,
            'slow_queries' => 0,
            'duplicate_queries' => 0,
            'queries_by_table' => [],
            'queries_by_type' => [],
        ];

        foreach ($queries as $query) {
            $executionTime = $query['time'];
            $queryStats['total_time'] += $executionTime;
            
            // Check for slow queries (more than 100ms)
            if ($executionTime > 100) {
                $slowQueries[] = [
                    'sql' => $query['query'],
                    'bindings' => $query['bindings'],
                    'time' => $executionTime,
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'user_id' => auth()->id(),
                    'timestamp' => now()->format('Y-m-d H:i:s'),
                ];
                $queryStats['slow_queries']++;
            }
            
            // Analyze query type and table
            $this->analyzeQueryStructure($query, $queryStats);
        }

        // Check for duplicate queries
        $queryHashes = [];
        foreach ($queries as $query) {
            $hash = md5($query['query']);
            if (isset($queryHashes[$hash])) {
                $duplicateQueries[] = [
                    'sql' => $query['query'],
                    'count' => $queryHashes[$hash]['count'] + 1,
                    'total_time' => $queryHashes[$hash]['total_time'] + $query['time'],
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'user_id' => auth()->id(),
                    'timestamp' => now()->format('Y-m-d H:i:s'),
                ];
                $queryHashes[$hash]['count']++;
                $queryHashes[$hash]['total_time'] += $query['time'];
                $queryStats['duplicate_queries']++;
            } else {
                $queryHashes[$hash] = [
                    'count' => 1,
                    'total_time' => $query['time'],
                ];
            }
        }

        // Log slow queries
        if (!empty($slowQueries)) {
            Log::warning('Slow queries detected', [
                'request_url' => $request->fullUrl(),
                'request_method' => $request->method(),
                'user_id' => auth()->id(),
                'slow_queries' => $slowQueries,
            ]);
        }

        // Log duplicate queries
        if (!empty($duplicateQueries)) {
            Log::warning('Duplicate queries detected', [
                'request_url' => $request->fullUrl(),
                'request_method' => $request->method(),
                'user_id' => auth()->id(),
                'duplicate_queries' => $duplicateQueries,
            ]);
        }

        // Store query statistics
        $this->storeQueryStats($queryStats, $request);
        
        // Store slow queries for dashboard
        if (!empty($slowQueries)) {
            $this->storeSlowQueries($slowQueries);
        }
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
}
