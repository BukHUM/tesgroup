<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_app_settings')) {
            $exists = DB::table('tb_app_settings')
                ->where('key', 'mobile_require_equipment_return_before_end_day')
                ->exists();
            if (! $exists) {
                DB::table('tb_app_settings')->insert([
                    'key' => 'mobile_require_equipment_return_before_end_day',
                    'value' => '0',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach (['tb_car', 'tb_printers', 'tb_scales', 'tb_inverters'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (! Schema::hasColumn($table, 'last_mobile_checkout_at')) {
                    $blueprint->timestamp('last_mobile_checkout_at')->nullable();
                }
                if (! Schema::hasColumn($table, 'last_mobile_latitude')) {
                    $blueprint->decimal('last_mobile_latitude', 10, 7)->nullable();
                }
                if (! Schema::hasColumn($table, 'last_mobile_longitude')) {
                    $blueprint->decimal('last_mobile_longitude', 11, 7)->nullable();
                }
                if (! Schema::hasColumn($table, 'last_mobile_location')) {
                    $blueprint->string('last_mobile_location', 255)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_app_settings')) {
            DB::table('tb_app_settings')
                ->where('key', 'mobile_require_equipment_return_before_end_day')
                ->delete();
        }

        foreach (['tb_car', 'tb_printers', 'tb_scales', 'tb_inverters'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                foreach ([
                    'last_mobile_checkout_at',
                    'last_mobile_latitude',
                    'last_mobile_longitude',
                    'last_mobile_location',
                ] as $col) {
                    if (Schema::hasColumn($table, $col)) {
                        $blueprint->dropColumn($col);
                    }
                }
            });
        }
    }
};
