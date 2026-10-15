<?php

namespace Tests\Unit;

use App\Models\ParentZone;
use Tests\TestCase;

class ParentZonePartialSelectTest extends TestCase
{
    public function test_is_all_regions_route_is_false_when_column_was_not_selected(): void
    {
        // newFromBuilder + exists=true activates preventAccessingMissingAttributes guards.
        $zone = (new ParentZone)->newFromBuilder([
            'id' => 1,
            'parent_id' => null,
            'parent_zone_name' => 'ทดสอบ',
        ]);
        $zone->exists = true;

        $this->assertArrayNotHasKey('applies_all_regions', $zone->getAttributes());
        $this->assertFalse($zone->isAllRegionsRoute());
        $this->assertTrue($zone->isRegion());
        $this->assertFalse($zone->isRoute());
        $this->assertSame('ทดสอบ', $zone->display_label);
    }

    public function test_route_helpers_tolerate_partial_select(): void
    {
        $zone = (new ParentZone)->newFromBuilder([
            'id' => 2,
            'parent_id' => 10,
            'parent_zone_code' => '01',
            'parent_zone_name' => 'สายเหนือ',
        ]);
        $zone->exists = true;
        $zone->setRelation('thailandProvinces', collect());

        $this->assertTrue($zone->isRoute());
        $this->assertFalse($zone->isAllRegionsRoute());
        $this->assertStringContainsString('01', $zone->routeListLabel());
    }
}
