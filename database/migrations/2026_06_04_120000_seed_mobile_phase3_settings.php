<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_app_settings')) {
            return;
        }

        $keys = [
            'mobile_maintenance_enabled' => '0',
            'mobile_maintenance_message' => 'ระบบปิดปรับปรุงชั่วคราว กรุณาลองใหม่ภายหลัง',
            'mobile_menu_collection_enabled' => '1',
            'mobile_menu_factory_enabled' => '1',
            'mobile_menu_checkin_prepare_enabled' => '1',
            'mobile_menu_tank_change_enabled' => '1',
            'mobile_menu_first_weight_enabled' => '1',
        ];

        $now = now();
        foreach ($keys as $key => $value) {
            if (DB::table('tb_app_settings')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('tb_app_settings')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_app_settings')) {
            return;
        }

        DB::table('tb_app_settings')->whereIn('key', [
            'mobile_maintenance_enabled',
            'mobile_maintenance_message',
            'mobile_menu_collection_enabled',
            'mobile_menu_factory_enabled',
            'mobile_menu_checkin_prepare_enabled',
            'mobile_menu_tank_change_enabled',
            'mobile_menu_first_weight_enabled',
        ])->delete();
    }
};
