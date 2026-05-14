<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * เพิ่ม parent_id: NULL = ระดับภาค, มีค่า = สายงานภายใต้ภาคนั้น
     * ข้อมูลเดิมที่ parent_id เป็น NULL ยังคงเป็น "ภาค" ได้ตามเดิม (ไม่บังคับย้ายใต้แถวสำรอง)
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_parent_zone')) {
            return;
        }

        if (Schema::hasColumn('tb_parent_zone', 'parent_id')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')
                ->nullable()
                ->after('id')
                ->comment('NULL=ภาค, มีค่า=สายงานภายใต้ภาค');
            $table->foreign('parent_id')
                ->references('id')
                ->on('tb_parent_zone')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_parent_zone') || ! Schema::hasColumn('tb_parent_zone', 'parent_id')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->dropColumn('parent_id');
        });
    }
};
