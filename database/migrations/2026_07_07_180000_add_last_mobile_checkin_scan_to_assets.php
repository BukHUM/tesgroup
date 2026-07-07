<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tb_car', 'tb_printers', 'tb_scales', 'tb_inverters'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (! Schema::hasColumn($table, 'last_mobile_checkin_at')) {
                    $blueprint->timestamp('last_mobile_checkin_at')->nullable();
                }
                if (! Schema::hasColumn($table, 'last_mobile_scan_status')) {
                    $blueprint->string('last_mobile_scan_status', 32)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['tb_car', 'tb_printers', 'tb_scales', 'tb_inverters'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                foreach (['last_mobile_checkin_at', 'last_mobile_scan_status'] as $col) {
                    if (Schema::hasColumn($table, $col)) {
                        $blueprint->dropColumn($col);
                    }
                }
            });
        }
    }
};
