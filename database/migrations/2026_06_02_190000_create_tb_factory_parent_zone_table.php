<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * โรงกำจัดรับขยะได้หลายภูมิภาค (เช่น โรงภาคกลางรับจากเหนือตอนล่างได้)
     */
    public function up(): void
    {
        if (Schema::hasTable('tb_factory_parent_zone')) {
            return;
        }

        Schema::create('tb_factory_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_id')->comment('โรงกำจัดมูลฝอย');
            $table->unsignedBigInteger('parent_zone_id')->comment('ภูมิภาค (tb_parent_zone ระดับภาค)');
            $table->timestamps();

            $table->unique(['factory_id', 'parent_zone_id'], 'uq_factory_parent_zone');
            $table->foreign('factory_id')->references('id')->on('tb_factory')->cascadeOnDelete();
            $table->foreign('parent_zone_id')->references('id')->on('tb_parent_zone')->cascadeOnDelete();
        });

        if (! Schema::hasTable('tb_factory') || ! Schema::hasColumn('tb_factory', 'parent_zone_id')) {
            return;
        }

        $zones = DB::table('tb_parent_zone')->get(['id', 'parent_id'])->keyBy('id');

        DB::table('tb_factory')
            ->whereNotNull('parent_zone_id')
            ->orderBy('id')
            ->chunkById(200, function ($factories) use ($zones): void {
                $rows = [];
                $now = now();

                foreach ($factories as $factory) {
                    $zoneId = (int) $factory->parent_zone_id;
                    $zone = $zones->get($zoneId);
                    if ($zone === null) {
                        continue;
                    }

                    $regionId = $zone->parent_id !== null ? (int) $zone->parent_id : $zoneId;

                    $rows[] = [
                        'factory_id' => (int) $factory->id,
                        'parent_zone_id' => $regionId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    DB::table('tb_factory_parent_zone')->insertOrIgnore($rows);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_factory_parent_zone');
    }
};
