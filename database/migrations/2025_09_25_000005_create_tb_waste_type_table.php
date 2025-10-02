<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tb_waste_type', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('waste_name', 255)->comment('ชื่อประเภทมูลฝอย');
            $table->string('note', 255)->nullable()->comment('หมายเหตุ');
            $table->timestamps();
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_waste_type');
    }
};
