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

    public function test_list_hospitals_for_route_returns_empty_when_route_missing(): void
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
}
