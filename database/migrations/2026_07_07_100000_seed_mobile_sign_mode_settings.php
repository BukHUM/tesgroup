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

        $now = now();
        $keys = [
            'mobile_sign_mode_tes',
            'mobile_sign_mode_customer',
            'mobile_sign_mode_fac',
        ];
        $defaults = (array) config('mobile.defaults', []);

        foreach ($keys as $key) {
            if (DB::table('tb_app_settings')->where('key', $key)->exists()) {
                continue;
            }

            DB::table('tb_app_settings')->insert([
                'key' => $key,
                'value' => (string) ($defaults[$key] ?? 'signature'),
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
            'mobile_sign_mode_tes',
            'mobile_sign_mode_customer',
            'mobile_sign_mode_fac',
        ])->delete();
    }
};
