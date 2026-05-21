<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tb_printers', 'tb_scales', 'tb_inverters'] as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'photo_path')) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) {
                $table->string('photo_path', 500)->nullable()->comment('พาธรูปอุปกรณ์ (public disk)');
            });
        }
    }

    public function down(): void
    {
        foreach (['tb_printers', 'tb_scales', 'tb_inverters'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'photo_path')) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }
    }
};
