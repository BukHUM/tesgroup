<?php

namespace Tests\Unit;

use App\Services\Portal\CustomerPortalQueryService;
use Carbon\Carbon;
use Tests\TestCase;

class PortalTransactionDetailTest extends TestCase
{
    private CustomerPortalQueryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CustomerPortalQueryService::class);
    }

    public function test_format_actual_time_shows_clock_on_same_doc_date(): void
    {
        $docDate = Carbon::parse('2026-07-07');
        $checkedIn = Carbon::parse('2026-07-07 09:14:00');

        $this->assertSame('09:14', $this->service->formatActualTime($checkedIn, $docDate));
    }

    public function test_format_actual_time_includes_date_when_not_same_day(): void
    {
        $docDate = Carbon::parse('2026-07-07');
        $checkedIn = Carbon::parse('2026-07-08 08:05:00');

        $this->assertSame('08/07/2026 08:05', $this->service->formatActualTime($checkedIn, $docDate));
    }

    public function test_format_actual_time_returns_null_for_missing_value(): void
    {
        $this->assertNull($this->service->formatActualTime(null));
    }
}
