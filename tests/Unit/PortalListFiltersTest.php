<?php

namespace Tests\Unit;

use App\Support\PortalListFilters;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PortalListFiltersTest extends TestCase
{
    #[Test]
    public function from_request_parses_filters(): void
    {
        $request = Request::create('/portal/transactions', 'GET', [
            'date_from' => '2026-01-01',
            'date_to' => '2026-06-30',
            'search' => 'TX-2026',
            'waste_type_id' => '3',
        ]);

        $filters = PortalListFilters::fromRequest($request);

        $this->assertSame('2026-01-01', $filters->dateFrom);
        $this->assertSame('2026-06-30', $filters->dateTo);
        $this->assertSame('TX-2026', $filters->search);
        $this->assertSame(3, $filters->wasteTypeId);
        $this->assertTrue($filters->hasAny());
        $this->assertTrue($filters->hasSearch());
    }

    #[Test]
    public function empty_search_is_normalized_to_null(): void
    {
        $request = Request::create('/portal/transactions', 'GET', [
            'search' => '   ',
        ]);

        $filters = PortalListFilters::fromRequest($request);

        $this->assertNull($filters->search);
        $this->assertFalse($filters->hasSearch());
        $this->assertFalse($filters->hasAny());
    }

    #[Test]
    public function query_params_omits_empty_values(): void
    {
        $filters = new PortalListFilters('2026-01-01', null, 'abc', null);

        $this->assertSame([
            'date_from' => '2026-01-01',
            'search' => 'abc',
        ], $filters->queryParams());
    }
}
