<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_parent_zone')) {
            return;
        }

        if (Schema::hasColumn('tb_parent_zone', 'mobile_skip_tank_on_truck')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->boolean('mobile_skip_tank_on_truck')
                ->default(false)
                ->after('mobile_allow_outside_factory_checkin')
                ->comment('สายขยะถุงโยน — ไม่บังคับสแกนถังขึ้นรถก่อนเดินทาง');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_parent_zone')) {
            return;
        }

        if (! Schema::hasColumn('tb_parent_zone', 'mobile_skip_tank_on_truck')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->dropColumn('mobile_skip_tank_on_truck');
        });
    }
};
