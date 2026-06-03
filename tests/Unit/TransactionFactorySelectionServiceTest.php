<?php

namespace Tests\Unit;

use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Services\TransactionFactorySelectionService;
use Tests\TestCase;

class TransactionFactorySelectionServiceTest extends TestCase
{
    private TransactionFactorySelectionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TransactionFactorySelectionService;
    }

    public function test_prefers_hospital_contract_factories(): void
    {
        $route = $this->route(10, 1);
        $hospital = $this->hospital(100, 10);
        $factories = collect([
            $this->factory(1, 10),
            $this->factory(2, 1),
            $this->factory(3, 1),
        ]);

        $allowed = $this->service->allowedFactoryIds($route, $hospital, [1], $factories);

        $this->assertSame([1], $allowed);
    }

    public function test_uses_route_factories_when_hospital_has_none(): void
    {
        $route = $this->route(10, 1);
        $hospital = $this->hospital(100, 10);
        $factories = collect([
            $this->factory(1, 10),
            $this->factory(2, 10),
            $this->factory(3, 1),
        ]);

        $allowed = $this->service->allowedFactoryIds($route, $hospital, [], $factories);

        $this->assertEqualsCanonicalizing([1, 2], $allowed);
    }

    public function test_uses_hospital_region_when_no_route_factories(): void
    {
        $route = $this->route(10, 1);
        $hospital = $this->hospital(100, 1);
        $factories = collect([
            $this->factory(1, 1),
            $this->factory(2, 1),
            $this->factory(3, 2),
        ]);

        $allowed = $this->service->allowedFactoryIds($route, $hospital, [], $factories);

        $this->assertEqualsCanonicalizing([1, 2], $allowed);
    }

    public function test_falls_back_to_all_factories_when_no_rule_matches(): void
    {
        $route = $this->route(10, 1);
        $hospital = $this->hospitalWithoutZone(100);
        $factories = collect([
            $this->factory(1, 99),
            $this->factory(2, 88),
        ]);

        $allowed = $this->service->allowedFactoryIds($route, $hospital, [], $factories);

        $this->assertNull($allowed);
    }

    public function test_matches_factory_serving_multiple_regions_via_pivot(): void
    {
        $route = $this->route(10, 1);
        $hospital = $this->hospital(100, 1);
        $factories = collect([
            $this->factory(1, 2, [1, 2]),
            $this->factory(2, 2, [2]),
        ]);

        $allowed = $this->service->allowedFactoryIds($route, $hospital, [], $factories);

        $this->assertEqualsCanonicalizing([1], $allowed);
    }

    private function route(int $id, int $regionId): ParentZone
    {
        $route = new ParentZone([
            'parent_id' => $regionId,
            'parent_zone_code' => '02',
            'parent_zone_name' => 'เชียงใหม่',
        ]);
        $route->id = $id;

        return $route;
    }

    private function hospital(int $id, int $parentZoneId): Hospital
    {
        $zone = new ParentZone(['parent_id' => $parentZoneId === 10 ? 1 : null]);
        $zone->id = $parentZoneId;

        $hospital = new Hospital(['parent_zone_id' => $parentZoneId]);
        $hospital->id = $id;
        $hospital->setRelation('parentZone', $zone);

        return $hospital;
    }

    private function hospitalWithoutZone(int $id): Hospital
    {
        $hospital = new Hospital(['parent_zone_id' => null]);
        $hospital->id = $id;
        $hospital->setRelation('parentZone', null);

        return $hospital;
    }

    private function factory(int $id, int $parentZoneId, array $regionIds = []): Factory
    {
        $zone = new ParentZone(['parent_id' => $parentZoneId === 10 ? 1 : ($parentZoneId === 1 ? null : 2)]);
        $zone->id = $parentZoneId;

        $factory = new Factory(['parent_zone_id' => $parentZoneId]);
        $factory->id = $id;
        $factory->setRelation('parentZone', $zone);

        if ($regionIds !== []) {
            $regions = collect($regionIds)->map(function (int $regionId): ParentZone {
                $region = new ParentZone(['parent_zone_name' => 'Region '.$regionId]);
                $region->id = $regionId;

                return $region;
            });
            $factory->setRelation('regions', $regions);
        }

        return $factory;
    }
}
