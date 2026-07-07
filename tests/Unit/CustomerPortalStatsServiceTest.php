<?php

namespace Tests\Unit;

use App\Services\Portal\CustomerPortalStatsService;
use App\Support\PortalTransactionTab;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class CustomerPortalStatsServiceTest extends TestCase
{
    public function test_due_end_for_report_caps_at_today(): void
    {
        $this->assertSame(
            '2026-07-07',
            CustomerPortalStatsService::dueEndForReport('2026-07-31', '2026-07-07'),
        );
    }

    public function test_due_end_for_report_uses_range_end_when_in_past(): void
    {
        $this->assertSame(
            '2026-05-31',
            CustomerPortalStatsService::dueEndForReport('2026-05-31', '2026-07-07'),
        );
    }

    public function test_due_end_for_current_month_caps_at_today(): void
    {
        Carbon::setTestNow('2026-07-07 12:00:00');

        $this->assertSame(
            '2026-07-07',
            CustomerPortalStatsService::dueEndForMonth(Carbon::parse('2026-07-01'), Carbon::now()),
        );

        Carbon::setTestNow();
    }

    public function test_due_end_for_past_month_uses_month_end(): void
    {
        Carbon::setTestNow('2026-07-07 12:00:00');

        $this->assertSame(
            '2026-06-30',
            CustomerPortalStatsService::dueEndForMonth(Carbon::parse('2026-06-01'), Carbon::now()),
        );

        Carbon::setTestNow();
    }

    public function test_all_tab_is_valid_for_stats_links(): void
    {
        $this->assertTrue(PortalTransactionTab::isValid(PortalTransactionTab::ALL));
        $this->assertSame(PortalTransactionTab::ALL, PortalTransactionTab::normalize(PortalTransactionTab::ALL));
    }

    public function test_scheduled_ahead_until_follows_stats_months(): void
    {
        Carbon::setTestNow('2026-07-07 12:00:00');

        $this->assertSame(
            '2026-10-07',
            CustomerPortalStatsService::scheduledAheadUntil(Carbon::now(), 3),
        );
        $this->assertSame(
            '2027-07-07',
            CustomerPortalStatsService::scheduledAheadUntil(Carbon::now(), 12),
        );

        Carbon::setTestNow();
    }
}
