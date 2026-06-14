<?php

namespace Tests\Unit;

use App\Services\Dashboard\DashboardStatsService;
use App\Support\DashboardTransactionScopes;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardStatsServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_overdue_snapshot_matches_open_backlog_rows(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            $this->markTestSkipped('tb_transaction not available in test database.');
        }

        Carbon::setTestNow(Carbon::parse('2026-06-14 15:00:00'));
        $today = '2026-06-14';

        $expected = (int) DB::table('tb_transaction')
            ->where('inactive', 0)
            ->whereNull('backlog_resolved_at')
            ->whereNull('completed_at')
            ->where('doc_date', '<', $today)
            ->count();

        if ($expected === 0) {
            $this->markTestSkipped('No open backlog rows in database.');
        }

        $stats = app(DashboardStatsService::class)->forPeriod('today', null);

        $this->assertSame($expected, $stats['overdue']);
        $this->assertSame($expected, DashboardTransactionScopes::countOverdueSnapshot($today, null));
    }
}
