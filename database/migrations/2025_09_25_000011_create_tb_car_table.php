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
        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('car_no', 10)->comment('ป้ายทะเบียนรถ');
            $table->string('note', 255)->nullable()->comment('หมายเหตุ');
            $table->string('qrcode', 50)->nullable()->comment('รหัส QR Code');
            $table->bigInteger('buy_id')->nullable()->comment('รหัสการซื้อ');
            $table->bigInteger('mile_number')->nullable()->comment('จำนวนไมล์');
            $table->string('gen_lot', 20)->nullable()->comment('รุ่น/ล็อตรถ');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->integer('seq')->nullable()->comment('ลำดับ');
            $table->string('car_approve_id', 100)->nullable()->comment('รหัสอนุมัติรถ');
            $table->smallInteger('car_approve_act')->default(0)->comment('สถานะการอนุมัติ');
            $table->timestamps();
            
            // Indexes
            $table->index('car_no');
            $table->index('inactive');
            $table->index('qrcode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_car');
    }
};
