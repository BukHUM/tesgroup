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
        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('tank_code', 50)->comment('รหัสถัง');
            $table->string('tank_name', 255)->comment('ชื่อถัง');
            $table->string('qrcode', 50)->nullable()->comment('รหัส QR Code');
            $table->decimal('capacity', 10, 2)->nullable()->comment('ความจุ (ลิตร)');
            $table->string('material', 100)->nullable()->comment('วัสดุ');
            $table->string('color', 50)->nullable()->comment('สี');
            $table->string('note', 255)->nullable()->comment('หมายเหตุ');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Indexes
            $table->index('tank_code');
            $table->index('qrcode');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_tank_qrcde');
    }
};
