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
        Schema::create('tb_qrcode_pre_fix', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('prefix_code', 10)->comment('รหัส Prefix');
            $table->string('prefix_name', 255)->comment('ชื่อ Prefix');
            $table->string('description', 255)->nullable()->comment('คำอธิบาย');
            $table->integer('current_number')->default(0)->comment('หมายเลขปัจจุบัน');
            $table->integer('number_length')->default(6)->comment('ความยาวหมายเลข');
            $table->string('format', 50)->default('{prefix}{number}')->comment('รูปแบบ QR Code');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Indexes
            $table->index('prefix_code');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_qrcode_pre_fix');
    }
};
