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
        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('transaction_id')->comment('รหัสรายการหลัก');
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->smallInteger('seq')->comment('ลำดับรายการ');
            $table->integer('waste_type_id')->comment('รหัสประเภทมูลฝอย');
            $table->bigInteger('qr_id')->comment('รหัส QR Code');
            $table->decimal('tank_weight', 5, 2)->comment('น้ำหนักถัง (กิโลกรัม)');
            $table->decimal('waste_weight', 7, 2)->comment('น้ำหนักมูลฝอย (กิโลกรัม)');
            $table->decimal('tank_waste_weight', 7, 2)->comment('น้ำหนักรวมถังและมูลฝอย (กิโลกรัม)');
            $table->timestamps();
            $table->string('qrcode', 50)->nullable()->comment('รหัส QR Code (ข้อความ)');
            $table->string('is_scan', 1)->nullable()->comment('สถานะการสแกน Y=สแกนแล้ว N=ยังไม่สแกน');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamp('delete_at')->nullable()->comment('วันที่ลบ (Soft Delete)');
            
            // Foreign keys - will be added later
            // $table->foreign('transaction_id')->references('id')->on('tb_transaction')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_dtl');
    }
};
