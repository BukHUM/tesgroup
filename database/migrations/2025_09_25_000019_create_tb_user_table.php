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
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('uname', 50)->comment('ชื่อผู้ใช้');
            $table->string('full_name', 255)->nullable()->comment('ชื่อ-นามสกุล');
            $table->string('phone', 50)->nullable()->comment('เบอร์โทรศัพท์');
            $table->string('email', 50)->nullable()->comment('อีเมล');
            $table->string('note', 255)->nullable()->comment('หมายเหตุ');
            $table->string('password', 255)->nullable()->comment('รหัสผ่าน');
            $table->string('user_img', 255)->nullable()->comment('รูปภาพผู้ใช้');
            $table->string('user_level', 5)->nullable()->comment('ระดับผู้ใช้');
            $table->timestamps();
            $table->string('user_code', 20)->nullable()->comment('รหัสผู้ใช้');
            $table->string('qrcode', 50)->nullable()->comment('รหัส QR Code');
            $table->bigInteger('buy_id')->nullable()->comment('รหัสการซื้อ');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->string('gen_lot', 20)->nullable()->comment('รุ่น/ล็อต');
            $table->integer('seq')->nullable()->comment('ลำดับ');
            $table->string('old_uid', 5)->nullable()->comment('รหัสผู้ใช้เดิม');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_user');
    }
};
