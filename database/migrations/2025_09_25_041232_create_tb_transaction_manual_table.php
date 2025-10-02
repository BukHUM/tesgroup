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
        Schema::create('tb_transaction_manual', function (Blueprint $table) {
            $table->id();
            $table->string('dt_group', 5)->comment('กลุ่มรายละเอียด');
            $table->bigInteger('group_id')->comment('รหัสกลุ่ม');
            $table->integer('seq')->default(0)->comment('ลำดับ');
            $table->bigInteger('qrid')->comment('รหัส QR Code');
            $table->decimal('waste_weight', 7, 2)->comment('น้ำหนักมูลฝอย (กิโลกรัม)');
            $table->bigInteger('created_by')->comment('ผู้สร้าง');
            $table->timestamp('created_date')->useCurrent()->comment('วันที่สร้าง');
            $table->bigInteger('updated_by')->comment('ผู้แก้ไขล่าสุด');
            $table->timestamp('updated_date')->useCurrent()->comment('วันที่แก้ไขล่าสุด');
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('batch', 50)->nullable()->comment('รหัสแบทช์');
            $table->bigInteger('tn_dtl_id')->nullable()->comment('รหัสรายละเอียดรายการหลัก');
            
            // Indexes
            $table->index('dt_group');
            $table->index('group_id');
            $table->index('qrid');
            $table->index('inactive');
            $table->index('tn_dtl_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_manual');
    }
};