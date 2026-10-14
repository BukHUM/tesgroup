<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Support\QueryMonitor;

/**
 * Query assertions for feature tests (needs project.query_monitor.enabled, on by default outside production).
 *
 *   use AssertsQueries;
 *
 *   public function test_order_list_has_no_duplicate_queries(): void
 *   {
 *       Order::factory()->count(30)->create();
 *
 *       $this->trackQueries(fn () => $this->actingAs($user)->get(route('orders.index'))->assertOk());
 *
 *       $this->assertNoDuplicateQueries();
 *       $this->assertQueryCountAtMost(15);
 *   }
 */
trait AssertsQueries
{
    protected function trackQueries(callable $callback): mixed
    {
        $this->queryMonitor()->reset();

        return $callback();
    }

    protected function assertNoDuplicateQueries(): void
    {
        $duplicates = $this->queryMonitor()->duplicates();

        $this->assertSame([], $duplicates, "Duplicate queries found:\n".collect($duplicates)
            ->map(fn (array $q): string => "  {$q['count']}× {$q['sql']}")
            ->implode("\n"));
    }

    protected function assertQueryCountAtMost(int $max): void
    {
        $total = $this->queryMonitor()->total();

        $this->assertLessThanOrEqual($max, $total, "Expected at most {$max} queries, {$total} were executed.");
    }

    private function queryMonitor(): QueryMonitor
    {
        return $this->app->make(QueryMonitor::class);
    }
}
