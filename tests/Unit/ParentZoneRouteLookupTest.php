<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\Inverter;
use App\Models\ParentZone;
use App\Support\ParentZoneRouteLookup;
use Tests\TestCase;

class ParentZoneRouteLookupTest extends TestCase
{
    protected function tearDown(): void
    {
        ParentZoneRouteLookup::resetCachedRoutesForTesting();

        parent::tearDown();
    }

    public function test_hydrate_route_region_reuses_preloaded_region_models(): void
    {
        $region = new ParentZone([
            'parent_zone_name' => 'ภาคกลาง',
        ]);
        $region->id = 4;

        $route = new ParentZone([
            'parent_id' => 4,
            'parent_zone_code' => '01',
            'parent_zone_name' => 'นครปฐม',
        ]);
        $route->id = 101;

        $hospital = new Hospital([
            'hospital_name' => 'โรงพยาบาลทดสอบ',
            'parent_zone_id' => 101,
        ]);
        $hospital->id = 1;
        $hospital->setRelation('parentZone', $route);

        $inverter = new Inverter(['model' => 'INV-1']);
        $inverter->id = 1;
        $inverter->setRelation('hospital', $hospital);

        ParentZoneRouteLookup::resetCachedRoutesForTesting();

        $routesProperty = new \ReflectionProperty(ParentZoneRouteLookup::class, 'activeRoutes');
        $routesProperty->setAccessible(true);
        $routesProperty->setValue(null, collect([$route->setRelation('parentZone', $region)]));

        ParentZoneRouteLookup::hydrateRouteRegionOnHospitalParentZones([$inverter]);

        $this->assertTrue($route->relationLoaded('parentZone'));
        $this->assertSame($region, $route->parentZone);
        $this->assertSame('ภาคกลาง', $route->parentZone->parent_zone_name);
    }

    public function test_hydrate_skips_when_route_region_already_loaded(): void
    {
        $region = new ParentZone(['parent_zone_name' => 'ภาคเหนือ']);
        $region->id = 2;

        $route = new ParentZone(['parent_id' => 2, 'parent_zone_name' => 'สาย A']);
        $route->id = 55;
        $route->setRelation('parentZone', $region);

        $hospital = new Hospital(['parent_zone_id' => 55]);
        $hospital->setRelation('parentZone', $route);

        $inverter = new Inverter();
        $inverter->setRelation('hospital', $hospital);

        ParentZoneRouteLookup::resetCachedRoutesForTesting();

        $routesProperty = new \ReflectionProperty(ParentZoneRouteLookup::class, 'activeRoutes');
        $routesProperty->setAccessible(true);
        $routesProperty->setValue(null, collect([$route]));

        ParentZoneRouteLookup::hydrateRouteRegionOnHospitalParentZones([$inverter]);

        $this->assertSame($region, $route->parentZone);
    }

    public function test_hydrate_copies_thailand_provinces_onto_bound_parent_zones(): void
    {
        $provinces = collect([(object) ['id' => 41, 'name_th' => 'อุดรธานี']]);

        $cachedRoute = new ParentZone([
            'parent_id' => 2,
            'parent_zone_code' => 'สาย 05',
            'parent_zone_name' => 'อุดรธานี',
        ]);
        $cachedRoute->id = 130;
        $cachedRoute->setRelation('thailandProvinces', $provinces);

        $boundRoute = new ParentZone([
            'parent_id' => 2,
            'parent_zone_code' => 'สาย 05',
            'parent_zone_name' => 'อุดรธานี',
        ]);
        $boundRoute->id = 130;

        $inverter = new Inverter;
        $inverter->setRelation('parentZones', collect([$boundRoute]));

        ParentZoneRouteLookup::resetCachedRoutesForTesting();

        $routesProperty = new \ReflectionProperty(ParentZoneRouteLookup::class, 'activeRoutes');
        $routesProperty->setAccessible(true);
        $routesProperty->setValue(null, collect([$cachedRoute]));

        ParentZoneRouteLookup::hydrateRouteRegionOnHospitalParentZones([$inverter]);

        $this->assertTrue($boundRoute->relationLoaded('thailandProvinces'));
        $this->assertSame($provinces, $boundRoute->thailandProvinces);
    }
}
