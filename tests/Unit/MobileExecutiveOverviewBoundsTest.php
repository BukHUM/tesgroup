<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileExecutiveOverviewService;
use Carbon\Carbon;
use Tests\TestCase;

class MobileExecutiveOverviewBoundsTest extends TestCase
{
    private MobileExecutiveOverviewService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(MobileExecutiveOverviewService::class);
    }

    public function test_resolve_bounds_defaults_to_today(): void
    {
        $today = now()->format('Y-m-d');

        [$start, $end, $period] = $this->service->resolveBounds('today', null, null);

        $this->assertSame($today, $start);
        $this->assertSame($today, $end);
        $this->assertSame('today', $period);
    }

    public function test_resolve_bounds_week_starts_on_monday(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-08 12:00:00'));

        try {
            [$start, $end, $period] = $this->service->resolveBounds('week', null, null);

            $this->assertSame('week', $period);
            $this->assertSame('2026-06-07', $start);
            $this->assertSame('2026-06-08', $end);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_resolve_bounds_custom_dates_override_period(): void
    {
        [$start, $end, $period] = $this->service->resolveBounds(
            'today',
            '2026-06-01',
            '2026-06-07',
        );

        $this->assertSame('2026-06-01', $start);
        $this->assertSame('2026-06-07', $end);
        $this->assertSame('custom', $period);
    }

    public function test_resolve_bounds_swaps_inverted_custom_dates(): void
    {
        [$start, $end, $period] = $this->service->resolveBounds(
            'month',
            '2026-06-10',
            '2026-06-01',
        );

        $this->assertSame('2026-06-01', $start);
        $this->assertSame('2026-06-10', $end);
        $this->assertSame('custom', $period);
    }
}
