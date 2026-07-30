<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_checkin')) {
            return;
        }

        Schema::table('tb_checkin', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_checkin', 'equipment_kind')) {
                $table->string('equipment_kind', 20)->nullable()->after('checkin_type');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_checkin') || ! Schema::hasColumn('tb_checkin', 'equipment_kind')) {
            return;
        }

        Schema::table('tb_checkin', function (Blueprint $table) {
            $table->dropColumn('equipment_kind');
        });
    }
};
