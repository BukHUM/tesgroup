<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_inverters', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_zone_id')->nullable()->after('efficiency')->comment('สายงานที่ใช้งาน');
            $table->index('parent_zone_id');
        });
    }

    public function down(): void
    {
        Schema::table('tb_inverters', function (Blueprint $table) {
            $table->dropIndex(['parent_zone_id']);
            $table->dropColumn('parent_zone_id');
        });
    }
};
