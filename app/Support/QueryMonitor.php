<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Log;

/**
 * Records queries per request (non-production) so duplicate and slow queries are visible.
 * Registered in ProjectServiceProvider; used by Tests\Concerns\AssertsQueries.
 */
final class QueryMonitor
{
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

    /** @return list<array{sql: string, count: int}> */
    public function duplicates(): array
    {
        return array_values(array_filter($this->queries, fn (array $q): bool => $q['count'] > 1));
    }

    public function total(): int
    {
        return $this->total;
    }

    public function reportAndReset(string $context): void
    {
        if ($this->duplicates() !== []) {
            Log::warning('Duplicate queries', ['context' => $context, 'queries' => $this->duplicates()]);
        }

        $this->reset();
    }

    public function reset(): void
    {
        $this->queries = [];
        $this->total = 0;
    }
}
