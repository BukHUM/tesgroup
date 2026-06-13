<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Services\HospitalRegionAssignerService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class HospitalRegionIdResolutionTest extends TestCase
{
    public function test_work_route_parent_zone_takes_priority_over_address_text(): void
    {
        $assigner = app(HospitalRegionAssignerService::class);
        $regionsByCode = collect(['CENTRAL' => 1, 'NORTH' => 2]);

        $route = new ParentZone([
            'id' => 10,
            'parent_id' => 1,
            'applies_all_regions' => false,
        ]);

        $hospital = new Hospital([
            'hospital_name' => 'รพ.เชียงใหม่',
            'address' => 'อำเภอเมือง จังหวัดเชียงใหม่',
            'note' => '',
            'zone_id' => null,
            'latitude' => null,
            'longitude' => null,
        ]);
        $hospital->setRelation('parentZone', $route);

        $this->assertSame(1, $assigner->resolveRegionIdForHospital($hospital, $regionsByCode));
    }

    public function test_address_text_used_when_no_resolvable_parent_zone(): void
    {
        $assigner = app(HospitalRegionAssignerService::class);
        $regionsByCode = collect(['NORTH' => 2, 'EAST' => 3]);

        $hospital = new Hospital([
            'hospital_name' => 'รพ.ทดสอบ',
            'address' => 'ตำบลในเมือง อำเภอเมือง จังหวัดเชียงใหม่',
            'note' => '',
            'zone_id' => null,
            'latitude' => null,
            'longitude' => null,
        ]);
        $hospital->setRelation('parentZone', null);

        $this->assertSame(2, $assigner->resolveRegionIdForHospital($hospital, $regionsByCode));
    }

    public function test_all_regions_route_falls_back_to_geo_not_parent_zone(): void
    {
        $assigner = app(HospitalRegionAssignerService::class);
        $regionsByCode = collect(['EAST' => 3]);

        $route = new ParentZone([
            'id' => 99,
            'parent_id' => null,
            'applies_all_regions' => true,
        ]);

        $hospital = new Hospital([
            'hospital_name' => 'รพ.พัทยา',
            'address' => '',
            'note' => '',
            'zone_id' => null,
            'latitude' => null,
            'longitude' => null,
        ]);
        $hospital->setRelation('parentZone', $route);

        $this->assertSame(3, $assigner->resolveRegionIdForHospital($hospital, $regionsByCode));
    }
}
