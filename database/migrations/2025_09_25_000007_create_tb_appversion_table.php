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
        Schema::create('tb_appversion', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('app_name', 100)->comment('ชื่อแอปพลิเคชัน');
            $table->string('version', 20)->comment('เวอร์ชัน');
            $table->string('build_number', 20)->nullable()->comment('หมายเลข Build');
            $table->string('platform', 50)->comment('แพลตฟอร์ม (android/ios)');
            $table->text('release_notes')->nullable()->comment('บันทึกการอัปเดต');
            $table->string('download_url', 255)->nullable()->comment('URL ดาวน์โหลด');
            $table->boolean('is_force_update')->default(false)->comment('บังคับอัปเดต');
            $table->boolean('is_latest')->default(false)->comment('เป็นเวอร์ชันล่าสุด');
            $table->date('release_date')->comment('วันที่ปล่อยเวอร์ชัน');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Indexes
            $table->index('app_name');
            $table->index('platform');
            $table->index('is_latest');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_appversion');
    }
};
