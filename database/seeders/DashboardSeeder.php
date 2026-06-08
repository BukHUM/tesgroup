<?php

namespace Database\Seeders;

use App\Models\Dashboard;
use App\Models\Role;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DashboardSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('tb_dashboards')) {
            return;
        }

        $now = now();
        $definitions = [
            ['code' => Dashboard::CODE_EXECUTIVE, 'name' => 'แดชบอร์ดผู้บริหาร', 'description' => 'KPI องค์กร กราฟ น้ำหนัก CSAT ต่ำ', 'sort_order' => 10],
            ['code' => Dashboard::CODE_OPERATIONS, 'name' => 'แดชบอร์ดปฏิบัติการ', 'description' => 'สถานะแยกตามสายงาน', 'sort_order' => 20],
            ['code' => Dashboard::CODE_ADMIN, 'name' => 'แดชบอร์ดระบบ', 'description' => 'ผู้ใช้ออนไลน์ ภาพรวมทุกสาย', 'sort_order' => 30],
            ['code' => Dashboard::CODE_DEFAULT, 'name' => 'แดชบอร์ดทั่วไป', 'description' => 'KPI วันนี้แบบย่อ', 'sort_order' => 40],
        ];

        $byCode = [];
        foreach ($definitions as $def) {
            $code = $def['code'];
            $layout = MobileHomeLayoutDefinition::presetForCode($code);
            $dashboard = Dashboard::query()->updateOrCreate(
                ['code' => $code],
                array_merge($def, [
                    'inactive' => 0,
                    'mobile_layout_json' => $layout,
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
            $byCode[$code] = $dashboard;
        }

        if (! Schema::hasTable('tb_role_dashboard')) {
            return;
        }

        $assignments = [
            'Admin' => [
                'codes' => [Dashboard::CODE_ADMIN, Dashboard::CODE_EXECUTIVE, Dashboard::CODE_OPERATIONS, Dashboard::CODE_DEFAULT],
                'default' => Dashboard::CODE_ADMIN,
            ],
            'System Admin' => [
                'codes' => [Dashboard::CODE_ADMIN, Dashboard::CODE_EXECUTIVE, Dashboard::CODE_OPERATIONS, Dashboard::CODE_DEFAULT],
                'default' => Dashboard::CODE_ADMIN,
            ],
            'Manager' => [
                'codes' => [Dashboard::CODE_EXECUTIVE, Dashboard::CODE_DEFAULT],
                'default' => Dashboard::CODE_EXECUTIVE,
            ],
            'Back Office' => [
                'codes' => [Dashboard::CODE_EXECUTIVE, Dashboard::CODE_DEFAULT],
                'default' => Dashboard::CODE_EXECUTIVE,
            ],
            'Staff' => [
                'codes' => [Dashboard::CODE_OPERATIONS, Dashboard::CODE_DEFAULT],
                'default' => Dashboard::CODE_OPERATIONS,
            ],
        ];

        foreach ($assignments as $roleName => $config) {
            $role = Role::query()->where('name', $roleName)->where('inactive', 0)->first();
            if (! $role) {
                continue;
            }

            $sync = [];
            foreach ($config['codes'] as $code) {
                if (! isset($byCode[$code])) {
                    continue;
                }
                $sync[$byCode[$code]->id] = [
                    'is_default' => $code === $config['default'],
                ];
            }

            if ($sync !== []) {
                $role->dashboards()->sync($sync);
            }
        }

        Role::query()->where('inactive', 0)->each(function (Role $role) use ($byCode) {
            if ($role->dashboards()->exists()) {
                return;
            }
            $role->dashboards()->sync([
                $byCode[Dashboard::CODE_DEFAULT]->id => ['is_default' => true],
            ]);
        });
    }
}
