<?php

namespace Database\Seeders;

use App\Models\ParentZone;
use Illuminate\Database\Seeder;

class ParentZoneSeeder extends Seeder
{
    /**
     * ภูมิภาคมาตรฐาน 7 รายการ (อัปเดตชื่อตามองค์กร / ไม่ลบ id เดิม)
     * รัน: php artisan db:seed --class=ParentZoneSeeder
     */
    public function run(): void
    {
        $regions = [
            ['parent_zone_code' => 'BANGKOK', 'parent_zone_name' => 'กรุงเทพและปริมณฑล'],
            ['parent_zone_code' => 'CENTRAL', 'parent_zone_name' => 'ภาคกลาง'],
            ['parent_zone_code' => 'NORTH', 'parent_zone_name' => 'ภาคเหนือ'],
            ['parent_zone_code' => 'EAST', 'parent_zone_name' => 'ภาคตะวันออก'],
            ['parent_zone_code' => 'WEST', 'parent_zone_name' => 'ภาคตะวันตก'],
            ['parent_zone_code' => 'SOUTH', 'parent_zone_name' => 'ภาคใต้'],
            ['parent_zone_code' => 'NORTHEAST', 'parent_zone_name' => 'ภาคตะวันออกเฉียงเหนือ'],
        ];

        foreach ($regions as $row) {
            $inactive = $row['parent_zone_code'] === 'WEST' ? 1 : 0;

            ParentZone::updateOrCreate(
                ['parent_zone_code' => $row['parent_zone_code']],
                [
                    'parent_id' => null,
                    'parent_zone_name' => $row['parent_zone_name'],
                    'inactive' => $inactive,
                    'update_by' => 0,
                ]
            );
        }

        // ภาคกลางตอนเหนือ — ไม่อยู่ในมาตรฐาน 7 ภูมิภาค ให้ปิดการใช้งาน (ข้อมูลเก่ายังอยู่)
        ParentZone::where('parent_zone_code', 'NORTH_CENTRAL')
            ->whereNull('parent_id')
            ->update(['inactive' => 1]);
    }
}
