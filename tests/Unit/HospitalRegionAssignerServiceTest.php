<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Services\HospitalRegionAssignerService;
use App\Services\ThailandProvinceGeoLookup;
use App\Support\HospitalLegacyZoneMapper;
use Tests\TestCase;

class HospitalRegionAssignerServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ThailandProvinceGeoLookup::resetCache();
    }

    public function test_legacy_zone_id_maps_to_region(): void
    {
        $this->assertSame('EAST', HospitalLegacyZoneMapper::regionCodeForZoneId('13.1'));

        $service = app(HospitalRegionAssignerService::class);
        $hospital = new Hospital([
            'hospital_name' => 'คลินิกทดสอบ',
            'note' => '',
            'zone_id' => '13.1',
            'latitude' => null,
            'longitude' => null,
        ]);

        $match = $service->resolve($hospital);

        $this->assertNotNull($match);
        $this->assertSame('EAST', $match['region_code']);
        $this->assertSame('legacy_zone_id', $match['source']);
    }

    public function test_trailing_comma_coordinates_resolve_region(): void
    {
        $lookup = app(ThailandProvinceGeoLookup::class);
        if (! $lookup->isAvailable()) {
            $this->markTestSkipped('GeoJSON not present');
        }

        $service = app(HospitalRegionAssignerService::class);
        $hospital = new Hospital([
            'hospital_name' => 'โรงพยาบาลทดสอบ',
            'note' => '',
            'zone_id' => null,
            'latitude' => '12.9947862,',
            'longitude' => '101.8961924',
        ]);

        $match = $service->resolve($hospital);

        $this->assertNotNull($match);
        $this->assertSame('EAST', $match['region_code']);
        $this->assertSame('จันทบุรี', $match['province']);
        $this->assertSame('coordinates', $match['source']);
    }

    public function test_city_alias_in_name_resolves_catalog(): void
    {
        $service = app(HospitalRegionAssignerService::class);
        $hospital = new Hospital([
            'hospital_name' => 'รพ.พัทยา สาขา 1',
            'note' => '',
            'zone_id' => null,
            'latitude' => null,
            'longitude' => null,
        ]);

        $match = $service->resolve($hospital);

        $this->assertNotNull($match);
        $this->assertSame('EAST', $match['region_code']);
        $this->assertSame('ชลบุรี', $match['province']);
        $this->assertSame('catalog', $match['source']);
    }
}
