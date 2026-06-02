<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_parent_zone_hospital_type')) {
            return;
        }

        Schema::create('tb_parent_zone_hospital_type', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_zone_id')->comment('สายงาน (tb_parent_zone)');
            $table->unsignedBigInteger('hospital_type_id')->comment('ประเภทโรงพยาบาล');
            $table->timestamps();

            $table->primary(['parent_zone_id', 'hospital_type_id'], 'pk_parent_zone_hospital_type');
            $table->foreign('parent_zone_id')
                ->references('id')
                ->on('tb_parent_zone')
                ->cascadeOnDelete();
            $table->foreign('hospital_type_id')
                ->references('id')
                ->on('tb_hospital_type')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_parent_zone_hospital_type');
    }
};
