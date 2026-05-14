<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ผูกรถ (tb_car) กับสายงาน (tb_parent_zone ที่มี parent_id = สาย)
     */
    public function up(): void
    {
        if (Schema::hasTable('tb_car_parent_zone')) {
            return;
        }

        Schema::create('tb_car_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('car_id')->comment('รหัสรถ');
            $table->unsignedBigInteger('parent_zone_id')->comment('รหัสสายงาน (tb_parent_zone ระดับสาย)');
            $table->timestamps();

            $table->unique(['car_id', 'parent_zone_id']);
            $table->foreign('car_id')->references('id')->on('tb_car')->cascadeOnDelete();
            $table->foreign('parent_zone_id')->references('id')->on('tb_parent_zone')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_car_parent_zone');
    }
};
