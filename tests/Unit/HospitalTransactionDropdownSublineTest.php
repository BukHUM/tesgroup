<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\ParentZone;
use Tests\TestCase;

class HospitalTransactionDropdownSublineTest extends TestCase
{
    public function test_subline_shows_code_route_and_region(): void
    {
        $region = new ParentZone(['parent_zone_name' => 'ภาคตะวันออกเฉียงเหนือ']);
        $region->id = 1;

        $route = new ParentZone([
            'parent_id' => 1,
            'parent_zone_code' => '02',
            'parent_zone_name' => 'นครราชสีมา',
        ]);
        $route->id = 10;
        $route->setRelation('parentZone', $region);

        $hospital = new Hospital([
            'hospital_code' => 'H152',
            'hospital_name' => 'โรงพยาบาลตัวอย่าง',
            'parent_zone_id' => 10,
        ]);
        $hospital->setRelation('parentZone', $route);

        $this->assertSame(
            'รหัส: H152 - สาย 02 - ภาคตะวันออกเฉียงเหนือ',
            $hospital->transactionDropdownSubline()
        );
    }

    public function test_subline_when_hospital_only_on_region(): void
    {
        $region = new ParentZone(['parent_zone_name' => 'ภาคเหนือ']);
        $region->id = 2;

        $hospital = new Hospital([
            'hospital_code' => 'HN01',
            'parent_zone_id' => 2,
        ]);
        $hospital->setRelation('parentZone', $region);

        $this->assertSame(
            'รหัส: HN01 - ยังไม่ระบุสาย - ภาคเหนือ',
            $hospital->transactionDropdownSubline()
        );
        $this->assertFalse($hospital->hasAssignedWorkRoute());
    }

    public function test_has_route_when_assigned_to_work_line(): void
    {
        $route = new ParentZone([
            'parent_id' => 1,
            'parent_zone_code' => '02',
        ]);
        $route->id = 10;

        $hospital = new Hospital(['parent_zone_id' => 10]);
        $hospital->setRelation('parentZone', $route);

        $this->assertTrue($hospital->hasAssignedWorkRoute());
    }
}
