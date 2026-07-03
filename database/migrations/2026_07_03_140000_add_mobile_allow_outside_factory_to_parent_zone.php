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

        if (Schema::hasColumn('tb_parent_zone', 'mobile_allow_outside_factory_checkin')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->boolean('mobile_allow_outside_factory_checkin')
                ->default(false)
                ->after('inactive')
                ->comment('อนุญาตเช็คอินเริ่มงานนอกรัศมีโรงกำจัด (สายวิ่งหลายจังหวัด)');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_parent_zone')) {
            return;
        }

        if (! Schema::hasColumn('tb_parent_zone', 'mobile_allow_outside_factory_checkin')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->dropColumn('mobile_allow_outside_factory_checkin');
        });
    }
};
