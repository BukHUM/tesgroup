<?php

namespace Tests\Unit;

use App\Services\ThailandProvinceGeoLookup;
use Tests\TestCase;

class ThailandProvinceGeoLookupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ThailandProvinceGeoLookup::resetCache();
    }

    public function test_maps_chanthaburi_from_coordinates(): void
    {
        $lookup = app(ThailandProvinceGeoLookup::class);
        if (! $lookup->isAvailable()) {
            $this->markTestSkipped('GeoJSON not present');
        }

        // โรงพยาบาลแก่งหางแมว (ตัวอย่างจากข้อมูลจริง)
        $province = $lookup->provinceAt(12.9947862, 101.8961924);

        $this->assertSame('จันทบุรี', $province);
    }

    public function test_rejects_zero_coordinates(): void
    {
        $lookup = app(ThailandProvinceGeoLookup::class);

        $this->assertNull($lookup->provinceAt(0.0, 0.0));
    }

    public function test_resolve_hospital_from_coordinates_without_province_in_name(): void
    {
        $lookup = app(ThailandProvinceGeoLookup::class);
        if (! $lookup->isAvailable()) {
            $this->markTestSkipped('GeoJSON not present');
        }

        $service = app(\App\Services\HospitalRegionAssignerService::class);
        $hospital = new \App\Models\Hospital([
            'hospital_name' => 'โรงพยาบาลแก่งหางแมว',
            'note' => '',
            'zone_id' => null,
            'latitude' => '12.9947862',
            'longitude' => '101.8961924',
        ]);

        $match = $service->resolve($hospital);

        $this->assertNotNull($match);
        $this->assertSame('EAST', $match['region_code']);
        $this->assertSame('จันทบุรี', $match['province']);
        $this->assertSame('coordinates', $match['source']);
    }
}
