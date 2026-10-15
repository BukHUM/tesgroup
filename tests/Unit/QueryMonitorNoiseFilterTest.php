<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\QueryMonitor;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class QueryMonitorNoiseFilterTest extends TestCase
{
    #[Test]
    public function report_ignores_twin_counts_and_sessions(): void
    {
        config(['project.query_monitor.duplicate_min_count' => 3]);

        $monitor = new QueryMonitor;
        $warnings = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$warnings): void {
            if ($event->level === 'warning' && str_contains((string) $event->message, 'Duplicate queries')) {
                $warnings[] = $event;
            }
        });

        $this->record($monitor, 'select * from "sessions" where "id" = ? limit 1', ['a'], 2);
        $this->record($monitor, 'select count(*) as aggregate from tb_transaction where inactive = ?', [0], 2);

        $monitor->reportAndReset('GET reports');

        $this->assertSame([], $warnings);
    }

    #[Test]
    public function report_logs_when_same_sql_runs_three_times(): void
    {
        config(['project.query_monitor.duplicate_min_count' => 3]);

        $monitor = new QueryMonitor;
        $warnings = [];

        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$warnings): void {
            if ($event->level === 'warning' && str_contains((string) $event->message, 'Duplicate queries')) {
                $warnings[] = $event->context['queries'] ?? [];
            }
        });

        $this->record($monitor, 'select count(*) as aggregate from tb_collection_satisfaction', [], 3);

        $monitor->reportAndReset('GET collection-satisfaction');

        $this->assertCount(1, $warnings);
        $this->assertSame(3, $warnings[0][0]['count'] ?? null);
    }

    #[Test]
    public function assert_helpers_still_see_count_two_as_duplicate(): void
    {
        $monitor = new QueryMonitor;
        $this->record($monitor, 'select count(*) as aggregate from tmp_x', [], 2);

        $this->assertCount(1, $monitor->duplicates());
        $this->assertSame([], $monitor->duplicates(3));
    }

    private function record(QueryMonitor $monitor, string $sql, array $bindings, int $times): void
    {
        $connection = DB::connection();
        for ($i = 0; $i < $times; $i++) {
            $monitor->record(new QueryExecuted($sql, $bindings, 1.0, $connection));
        }
    }
}
