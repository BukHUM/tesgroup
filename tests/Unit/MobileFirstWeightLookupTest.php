<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileFirstWeightService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileFirstWeightLookupTest extends TestCase
{
    public function test_list_routes_for_picker_returns_array(): void
    {
        if (! Schema::hasTable('tb_parent_zone')) {
            $this->markTestSkipped('tb_parent_zone not available in test database');
        }

        $rows = app(MobileFirstWeightService::class)->listRoutesForPicker();

        $this->assertIsArray($rows);
        if ($rows !== []) {
            $this->assertArrayHasKey('id', $rows[0]);
            $this->assertArrayHasKey('hospital_name', $rows[0]);
        }
    }

    public function test_lookup_tank_returns_null_for_empty_qrcode(): void
    {
        $this->assertNull(app(MobileFirstWeightService::class)->lookupTank(''));
    }

    public function test_list_for_route_without_hospital_filters_by_onsite(): void
    {
        $rows = app(MobileFirstWeightService::class)->listHospitalsForRoute(0);

        $this->assertSame([], $rows);
    }

    public function test_list_all_hospitals_for_picker_returns_array(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            $this->markTestSkipped('tb_hospital not available in test database');
        }

        $rows = app(MobileFirstWeightService::class)->listAllHospitalsForPicker();

        $this->assertIsArray($rows);
        if ($rows !== []) {
            $this->assertArrayHasKey('hospital_name', $rows[0]);
        }
    }

    public function test_is_valid_onsite_allows_unbound_marker(): void
    {
        $service = app(MobileFirstWeightService::class);

        $this->assertFalse($service->isValidOnsite(''));
        $this->assertTrue($service->isValidOnsite(MobileFirstWeightService::ONSITE_UNBOUND));
        $this->assertTrue($service->isValidOnsite('42'));
        $this->assertTrue($service->isUnboundOnsite(MobileFirstWeightService::ONSITE_UNBOUND));
        $this->assertFalse($service->isUnboundOnsite('42'));
    }
}
