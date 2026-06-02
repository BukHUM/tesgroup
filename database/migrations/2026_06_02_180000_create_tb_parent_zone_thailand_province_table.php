<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_parent_zone_thailand_province')) {
            return;
        }

        Schema::create('tb_parent_zone_thailand_province', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_zone_id')->comment('สายงาน (tb_parent_zone)');
            $table->unsignedBigInteger('thailand_province_id')->comment('จังหวัด (tb_thailand_province)');
            $table->timestamps();

            $table->primary(['parent_zone_id', 'thailand_province_id'], 'pk_parent_zone_thailand_province');
            $table->foreign('parent_zone_id')
                ->references('id')
                ->on('tb_parent_zone')
                ->cascadeOnDelete();
            $table->foreign('thailand_province_id')
                ->references('id')
                ->on('tb_thailand_province')
                ->cascadeOnDelete();
        });

        if (Schema::hasColumn('tb_parent_zone', 'thailand_province_id')) {
            DB::table('tb_parent_zone')
                ->whereNotNull('thailand_province_id')
                ->orderBy('id')
                ->each(function ($row) {
                    DB::table('tb_parent_zone_thailand_province')->insertOrIgnore([
                        'parent_zone_id' => $row->id,
                        'thailand_province_id' => $row->thailand_province_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                });

            Schema::table('tb_parent_zone', function (Blueprint $table) {
                $table->dropForeign(['thailand_province_id']);
                $table->dropColumn('thailand_province_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_parent_zone_thailand_province')) {
            return;
        }

        if (Schema::hasTable('tb_parent_zone') && ! Schema::hasColumn('tb_parent_zone', 'thailand_province_id')) {
            Schema::table('tb_parent_zone', function (Blueprint $table) {
                $table->unsignedBigInteger('thailand_province_id')
                    ->nullable()
                    ->after('parent_id');

                if (Schema::hasTable('tb_thailand_province')) {
                    $table->foreign('thailand_province_id')
                        ->references('id')
                        ->on('tb_thailand_province')
                        ->nullOnDelete();
                }
            });

            $firstByRoute = DB::table('tb_parent_zone_thailand_province')
                ->select('parent_zone_id', DB::raw('MIN(thailand_province_id) as thailand_province_id'))
                ->groupBy('parent_zone_id')
                ->get();

            foreach ($firstByRoute as $row) {
                DB::table('tb_parent_zone')
                    ->where('id', $row->parent_zone_id)
                    ->update(['thailand_province_id' => $row->thailand_province_id]);
            }
        }

        Schema::dropIfExists('tb_parent_zone_thailand_province');
    }
};
