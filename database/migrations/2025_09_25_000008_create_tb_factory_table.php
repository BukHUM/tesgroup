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
        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('shot_name', 255)->comment('ชื่อย่อโรงกำจัดมูลฝอย');
            $table->string('full_name', 255)->comment('ชื่อเต็มโรงกำจัดมูลฝอย');
            $table->string('factory_code', 10)->nullable()->comment('รหัสโรงกำจัดมูลฝอย');
            $table->string('address', 255)->nullable()->comment('ที่อยู่');
            $table->string('phone', 100)->nullable()->comment('เบอร์โทรศัพท์');
            $table->string('fax', 100)->nullable()->comment('เบอร์แฟกซ์');
            $table->string('latitude', 50)->nullable()->comment('ละติจูด');
            $table->string('longitude', 50)->nullable()->comment('ลองจิจูด');
            $table->string('note', 255)->nullable()->comment('หมายเหตุ');
            $table->timestamps();
            $table->bigInteger('parent_zone_id')->nullable()->comment('รหัสเขต');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_factory');
    }
};
