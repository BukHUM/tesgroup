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
        Schema::create('tb_department', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('dep_id', 3)->comment('รหัสแผนก');
            $table->string('dep_name', 255)->comment('ชื่อแผนก');
            $table->string('note', 255)->nullable()->comment('หมายเหตุ');
            $table->timestamps();
            
            // สิทธิ์การเข้าถึงหน้าเว็บ
            $table->string('web_login', 255)->nullable()->comment('สิทธิ์เข้าสู่ระบบ');
            $table->string('web_user', 255)->nullable()->comment('สิทธิ์จัดการผู้ใช้');
            $table->string('web_hospital', 255)->nullable()->comment('สิทธิ์จัดการโรงพยาบาล');
            $table->string('web_factory', 255)->nullable()->comment('สิทธิ์จัดการโรงกำจัดมูลฝอย');
            $table->string('web_tank', 255)->nullable()->comment('สิทธิ์จัดการถัง');
            $table->string('web_waste_type', 255)->nullable()->comment('สิทธิ์จัดการประเภทมูลฝอย');
            $table->string('web_transection', 255)->nullable()->comment('สิทธิ์จัดการรายการ');
            $table->string('web_qrcode', 255)->nullable()->comment('สิทธิ์จัดการ QR Code');
            $table->string('web_report', 255)->nullable()->comment('สิทธิ์ดูรายงาน');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_department');
    }
};
