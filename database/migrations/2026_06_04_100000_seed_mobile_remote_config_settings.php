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
        $defaults = (array) config('mobile.defaults', []);
        $defaults['mobile_config_version'] = '1';

        foreach ($defaults as $key => $value) {
            $exists = DB::table('tb_app_settings')->where('key', $key)->exists();
            if ($exists) {
                continue;
            }
            DB::table('tb_app_settings')->insert([
                'key' => $key,
                'value' => (string) $value,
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

        $keys = array_keys((array) config('mobile.defaults', []));
        $keys[] = (string) config('mobile.config_version_key', 'mobile_config_version');

        DB::table('tb_app_settings')->whereIn('key', $keys)->delete();
    }
};
