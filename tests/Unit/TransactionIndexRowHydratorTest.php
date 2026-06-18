<?php

namespace Tests\Unit;

use App\Models\ParentZone;
use App\Services\TransactionIndexRowHydrator;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionIndexRowHydratorTest extends TestCase
{
    #[Test]
    public function resolve_route_label_prefers_transaction_route(): void
    {
        $route = new ParentZone([
            'parent_id' => 1,
            'parent_zone_code' => '01',
            'parent_zone_name' => 'สมุทรปราการ',
        ]);
        $route->id = 10;
        $route->setRelation('thailandProvinces', collect());
        $route->setRelation('parentZone', null);

        $hospitalRoute = new ParentZone([
            'parent_id' => 2,
            'parent_zone_code' => '99',
            'parent_zone_name' => 'อื่น',
        ]);
        $hospitalRoute->id = 20;
        $hospitalRoute->setRelation('thailandProvinces', collect());
        $hospitalRoute->setRelation('parentZone', null);

        $zones = collect([10 => $route, 20 => $hospitalRoute]);

        $row = (object) [
            'route_parent_zone_id' => 10,
            'hospital_parent_zone_id' => 20,
        ];

        $label = app(TransactionIndexRowHydrator::class)->resolveRouteDisplayLabel($row, $zones);

        $this->assertSame('สาย 01 - สมุทรปราการ', $label);
    }

    #[Test]
    public function resolve_route_label_falls_back_to_hospital_route(): void
    {
        $hospitalRoute = new ParentZone([
            'parent_id' => 2,
            'parent_zone_code' => '01',
            'parent_zone_name' => 'สมุทรปราการ',
        ]);
        $hospitalRoute->id = 20;
        $hospitalRoute->setRelation('thailandProvinces', collect());
        $hospitalRoute->setRelation('parentZone', null);

        $zones = collect([20 => $hospitalRoute]);

        $row = (object) [
            'route_parent_zone_id' => null,
            'hospital_parent_zone_id' => 20,
        ];

        $label = app(TransactionIndexRowHydrator::class)->resolveRouteDisplayLabel($row, $zones);

        $this->assertSame('สาย 01 - สมุทรปราการ', $label);
    }

    #[Test]
    public function resolve_route_label_returns_null_when_no_route(): void
    {
        $region = new ParentZone([
            'parent_id' => null,
            'parent_zone_code' => 'R01',
            'parent_zone_name' => 'ภาคกลาง',
        ]);
        $region->id = 5;

        $row = (object) [
            'route_parent_zone_id' => null,
            'hospital_parent_zone_id' => 5,
        ];

        $label = app(TransactionIndexRowHydrator::class)->resolveRouteDisplayLabel(
            $row,
            collect([5 => $region]),
        );

        $this->assertNull($label);
    }
}
