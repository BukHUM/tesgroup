<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Log;

/**
 * Records queries per request so duplicate and slow queries are visible when enabled.
 * Registered in ProjectServiceProvider; used by Tests\Concerns\AssertsQueries.
 */
final class QueryMonitor
{
    /** @var list<string> Table/name fragments skipped when reporting (framework noise). */
    private const IGNORE_SQL_FRAGMENTS = [
        'sessions',
        'cache',
        'cache_locks',
        '`jobs`',
        '"jobs"',
    ];

    /** @var array<string, array{sql: string, count: int}> */
    private array $queries = [];

    private int $total = 0;

    public function record(QueryExecuted $query): void
    {
        $key = $query->connectionName.'|'.$query->sql.'|'.json_encode($query->bindings);

        $this->queries[$key] ??= ['sql' => $query->sql, 'count' => 0];
        $this->queries[$key]['count']++;
        $this->total++;

        $slowMs = (int) config('project.query_monitor.slow_ms', 100);

        if ($query->time >= $slowMs) {
            Log::warning('Slow query', ['ms' => $query->time, 'sql' => $query->sql]);
        }
    }

    /**
     * @return list<array{sql: string, count: int}>
     */
    public function duplicates(int $minCount = 2): array
    {
        return array_values(array_filter(
            $this->queries,
            fn (array $q): bool => $q['count'] >= $minCount && ! $this->isIgnoredSql($q['sql'])
        ));
    }

    public function total(): int
    {
        return $this->total;
    }

    public function reportAndReset(string $context): void
    {
        $minCount = max(2, (int) config('project.query_monitor.duplicate_min_count', 3));
        $duplicates = $this->duplicates($minCount);

        if ($duplicates !== []) {
            Log::warning('Duplicate queries', ['context' => $context, 'queries' => $duplicates]);
        }

        $this->reset();
    }

    public function reset(): void
    {
        $this->queries = [];
        $this->total = 0;
    }

    private function isIgnoredSql(string $sql): bool
    {
        $normalized = strtolower($sql);

        foreach (self::IGNORE_SQL_FRAGMENTS as $fragment) {
            if (str_contains($normalized, strtolower($fragment))) {
                return true;
            }
        }

        return false;
    }
}
