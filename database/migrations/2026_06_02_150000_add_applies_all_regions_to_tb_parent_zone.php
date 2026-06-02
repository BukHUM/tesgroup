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

        if (Schema::hasColumn('tb_parent_zone', 'applies_all_regions')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->boolean('applies_all_regions')
                ->default(false)
                ->after('parent_id')
                ->comment('สายงานครอบคลุมทุกภูมิภาค (1 record ไม่ผูกภาคเดียว)');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_parent_zone') || ! Schema::hasColumn('tb_parent_zone', 'applies_all_regions')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->dropColumn('applies_all_regions');
        });
    }
};
