<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\ThailandProvince;
use App\Services\RouteEntityAssignmentService;
use ReflectionMethod;
use Tests\TestCase;

class RouteEntityAssignmentServiceTest extends TestCase
{
    public function test_hospital_assign_scope_label_lists_route_provinces(): void
    {
        $route = new ParentZone(['parent_id' => 1, 'parent_zone_name' => 'สาย 02']);
        $route->id = 99;
        $route->setRelation('thailandProvinces', collect([
            new ThailandProvince(['name_th' => 'นครราชสีมา', 'inactive' => false]),
            new ThailandProvince(['name_th' => 'บุรีรัมย์', 'inactive' => false]),
            new ThailandProvince(['name_th' => 'ศรีสะเกษ', 'inactive' => false]),
        ]));

        $label = app(RouteEntityAssignmentService::class)->hospitalAssignScopeLabel($route);

        $this->assertStringContainsString('นครราชสีมา', $label);
        $this->assertStringContainsString('บุรีรัมย์', $label);
        $this->assertStringContainsString('ศรีสะเกษ', $label);
    }

    public function test_filter_hospitals_by_route_provinces(): void
    {
        $route = new ParentZone(['parent_id' => 5]);
        $route->id = 10;
        $route->setRelation('thailandProvinces', collect([
            new ThailandProvince(['name_th' => 'นครราชสีมา', 'inactive' => false]),
            new ThailandProvince(['name_th' => 'บุรีรัมย์', 'inactive' => false]),
        ]));

        $hospitals = collect([
            tap(new Hospital([
                'hospital_name' => 'รพ.นครราชสีมา',
                'note' => '',
                'parent_zone_id' => 5,
            ]), fn (Hospital $h) => $h->id = 1),
            tap(new Hospital([
                'hospital_name' => 'รพ.บุรีรัมย์',
                'note' => '',
                'parent_zone_id' => 5,
            ]), fn (Hospital $h) => $h->id = 2),
            tap(new Hospital([
                'hospital_name' => 'รพ.เชียงใหม่',
                'note' => '',
                'parent_zone_id' => 5,
            ]), fn (Hospital $h) => $h->id = 3),
            tap(new Hospital([
                'hospital_name' => 'รพ.ในสายแล้ว',
                'note' => '',
                'parent_zone_id' => 10,
            ]), fn (Hospital $h) => $h->id = 4),
        ]);

        $service = app(RouteEntityAssignmentService::class);
        $method = new ReflectionMethod(RouteEntityAssignmentService::class, 'filterHospitalsByRouteProvinces');
        $method->setAccessible(true);

        $result = $method->invoke($service, $route, $hospitals);

        $this->assertSame([1, 2, 4], $result->pluck('id')->all());
    }
}
