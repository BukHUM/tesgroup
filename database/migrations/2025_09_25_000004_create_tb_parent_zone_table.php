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
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('parent_zone_code', 50)->nullable()->comment('รหัสเขต');
            $table->string('parent_zone_name', 255)->comment('ชื่อเขต');
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->timestamps();
            $table->bigInteger('update_by')->default(0)->comment('ผู้แก้ไขล่าสุด');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_parent_zone');
    }
};
