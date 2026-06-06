<?php

namespace Tests\Unit;

use App\Services\HospitalCollectionStatsService;
use Illuminate\Http\Request;
use Tests\TestCase;

class HospitalCollectionStatsServiceTest extends TestCase
{
    public function test_resolve_filter_this_month_and_daily_view(): void
    {
        $service = new HospitalCollectionStatsService;
        $filter = $service->resolveFilter(Request::create('/', 'GET', [
            'period' => 'this_month',
            'view' => 'day',
        ]));

        $this->assertSame('this_month', $filter['period']);
        $this->assertSame('day', $filter['view']);
        $this->assertSame(now()->startOfMonth()->toDateString(), $filter['start_date']);
        $this->assertSame(now()->endOfMonth()->toDateString(), $filter['end_date']);
    }

    public function test_resolve_filter_custom_requires_dates_or_defaults(): void
    {
        $service = new HospitalCollectionStatsService;
        $filter = $service->resolveFilter(Request::create('/', 'GET', [
            'period' => 'custom',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
        ]));

        $this->assertTrue($filter['custom']);
        $this->assertSame('2026-01-01', $filter['start_date']);
        $this->assertSame('2026-03-31', $filter['end_date']);
    }
}
