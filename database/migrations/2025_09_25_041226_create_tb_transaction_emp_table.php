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
        Schema::create('tb_transaction_emp', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->bigInteger('tn_id')->comment('รหัสรายการหลัก');
            $table->bigInteger('qr_id')->comment('รหัส QR Code');
            $table->string('qr', 50)->comment('รหัส QR Code (ข้อความ)');
            $table->string('dt_group', 15)->comment('กลุ่มรายละเอียด');
            $table->bigInteger('update_by')->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            $table->string('latitude', 25)->nullable()->comment('ละติจูด');
            $table->string('longitude', 25)->nullable()->comment('ลองจิจูด');
            $table->text('chk_address')->nullable()->comment('ที่อยู่ที่ตรวจสอบ');
            
            // Indexes
            $table->index('tn_id');
            $table->index('qr_id');
            $table->index('inactive');
            $table->index('dt_group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_emp');
    }
};