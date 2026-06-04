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

        $key = 'mobile_home_employee_profile_enabled';
        if (DB::table('tb_app_settings')->where('key', $key)->exists()) {
            return;
        }

        DB::table('tb_app_settings')->insert([
            'key' => $key,
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_app_settings')) {
            return;
        }

        DB::table('tb_app_settings')->where('key', 'mobile_home_employee_profile_enabled')->delete();
    }
};
