<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ParentZoneSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $zones = [
            [
                'id' => 1,
                'parent_zone_code' => 'NORTH',
                'parent_zone_name' => 'ภาคเหนือ',
                'inactive' => 0,
                'update_by' => 0,
            ],
            [
                'id' => 2,
                'parent_zone_code' => 'NORTHEAST',
                'parent_zone_name' => 'ภาคตะวันออกเฉียงเหนือ',
                'inactive' => 0,
                'update_by' => 0,
            ],
            [
                'id' => 3,
                'parent_zone_code' => 'NORTH_CENTRAL',
                'parent_zone_name' => 'ภาคกลางตอนเหนือ',
                'inactive' => 0,
                'update_by' => 0,
            ],
            [
                'id' => 4,
                'parent_zone_code' => 'CENTRAL',
                'parent_zone_name' => 'ภาคกลาง',
                'inactive' => 0,
                'update_by' => 0,
            ],
            [
                'id' => 5,
                'parent_zone_code' => 'BANGKOK',
                'parent_zone_name' => 'กรุงเทพมหานครและปริมณฑล',
                'inactive' => 0,
                'update_by' => 0,
            ],
            [
                'id' => 6,
                'parent_zone_code' => 'EAST',
                'parent_zone_name' => 'ภาคตะวันออก',
                'inactive' => 0,
                'update_by' => 0,
            ],
            [
                'id' => 7,
                'parent_zone_code' => 'SOUTH',
                'parent_zone_name' => 'ภาคใต้',
                'inactive' => 0,
                'update_by' => 0,
            ],
            [
                'id' => 8,
                'parent_zone_code' => 'WEST',
                'parent_zone_name' => 'ภาคตะวันตก',
                'inactive' => 0,
                'update_by' => 0,
            ],
        ];

        foreach ($zones as $zone) {
            \App\Models\ParentZone::updateOrCreate(
                ['id' => $zone['id']],
                $zone
            );
        }
    }
}
