<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_parent_zone') || Schema::hasColumn('tb_parent_zone', 'thailand_province_id')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->unsignedBigInteger('thailand_province_id')
                ->nullable()
                ->after('parent_id')
                ->comment('จังหวัดที่สายงานครอบคลุม (tb_thailand_province)');

            if (Schema::hasTable('tb_thailand_province')) {
                $table->foreign('thailand_province_id')
                    ->references('id')
                    ->on('tb_thailand_province')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_parent_zone') || ! Schema::hasColumn('tb_parent_zone', 'thailand_province_id')) {
            return;
        }

        Schema::table('tb_parent_zone', function (Blueprint $table) {
            $table->dropForeign(['thailand_province_id']);
            $table->dropColumn('thailand_province_id');
        });
    }
};
