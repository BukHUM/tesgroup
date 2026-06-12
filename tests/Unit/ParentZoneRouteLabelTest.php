<?php

namespace Tests\Unit;

use App\Models\ParentZone;
use App\Models\ThailandProvince;
use Tests\TestCase;

class ParentZoneRouteLabelTest extends TestCase
{
    public function test_route_code_label_formats_numeric_code(): void
    {
        $route = new ParentZone([
            'parent_id' => 1,
            'parent_zone_code' => '01',
            'parent_zone_name' => 'นครราชสีมา / ศรีสะเกษ / บุรีรัมย์',
        ]);
        $route->id = 12;

        $this->assertSame('สาย 01', $route->routeCodeLabel());
    }

    public function test_route_hospital_display_label_with_provinces(): void
    {
        $route = new ParentZone([
            'parent_id' => 1,
            'parent_zone_code' => '01',
            'parent_zone_name' => 'นครราชสีมา / ศรีสะเกษ / บุรีรัมย์',
        ]);
        $route->id = 10;
        $route->setRelation('thailandProvinces', collect([
            new ThailandProvince(['name_th' => 'นครราชสีมา', 'inactive' => false]),
            new ThailandProvince(['name_th' => 'ศรีสะเกษ', 'inactive' => false]),
            new ThailandProvince(['name_th' => 'บุรีรัมย์', 'inactive' => false]),
        ]));

        $label = $route->routeHospitalDisplayLabel();

        $this->assertSame(
            'สาย 01 - นครราชสีมา, ศรีสะเกษ, บุรีรัมย์',
            $label
        );
    }

    public function test_route_hospital_display_label_does_not_duplicate_sai_prefix(): void
    {
        $route = new ParentZone([
            'parent_id' => 1,
            'parent_zone_code' => 'สาย 02',
            'parent_zone_name' => 'นครราชสีมา / ศรีสะเกษ / บุรีรัมย์',
        ]);
        $route->id = 11;
        $route->setRelation('thailandProvinces', collect([
            new ThailandProvince(['name_th' => 'นครราชสีมา', 'inactive' => false]),
            new ThailandProvince(['name_th' => 'ศรีสะเกษ', 'inactive' => false]),
            new ThailandProvince(['name_th' => 'บุรีรัมย์', 'inactive' => false]),
        ]));

        $label = $route->routeHospitalDisplayLabel();

        $this->assertSame(
            'สาย 02 - นครราชสีมา, ศรีสะเกษ, บุรีรัมย์',
            $label
        );
    }
}
