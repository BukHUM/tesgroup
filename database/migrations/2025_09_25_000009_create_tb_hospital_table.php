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
        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('hospital_name', 255)->comment('ชื่อโรงพยาบาล');
            $table->string('tel', 100)->nullable()->comment('เบอร์โทรศัพท์');
            $table->time('time_in')->nullable()->comment('เวลารับบริการ');
            $table->time('time_out')->nullable()->comment('เวลาปิดบริการ');
            $table->string('latitude', 50)->nullable()->comment('ละติจูด');
            $table->string('longitude', 50)->nullable()->comment('ลองจิจูด');
            $table->string('email011', 255)->nullable()->comment('อีเมลหลัก');
            $table->string('email012', 255)->nullable()->comment('อีเมลสำรอง');
            $table->string('email02', 255)->nullable()->comment('อีเมลเพิ่มเติม 1');
            $table->string('email03', 255)->nullable()->comment('อีเมลเพิ่มเติม 2');
            $table->string('email04', 255)->nullable()->comment('อีเมลเพิ่มเติม 3');
            $table->string('email05', 255)->nullable()->comment('อีเมลเพิ่มเติม 4');
            $table->string('zone_id', 50)->nullable()->comment('รหัสโซน');
            $table->string('hospital_code', 50)->nullable()->comment('รหัสโรงพยาบาล');
            $table->string('hospital_type', 50)->nullable()->comment('ประเภทโรงพยาบาล');
            $table->string('payment_type1', 50)->nullable()->comment('ประเภทการชำระเงิน 1');
            $table->string('payment_type2', 50)->nullable()->comment('ประเภทการชำระเงิน 2');
            $table->string('payment_type3', 50)->nullable()->comment('ประเภทการชำระเงิน 3');
            $table->text('note')->nullable()->comment('หมายเหตุ');
            $table->bigInteger('parent_zone_id')->nullable()->comment('รหัสเขต');
            $table->bigInteger('old_hospital_id')->nullable()->comment('รหัสโรงพยาบาลเดิม');
            $table->bigInteger('contract_id')->nullable()->comment('รหัสสัญญา');
            $table->bigInteger('created_by')->default(0)->comment('ผู้สร้าง');
            $table->bigInteger('updated_by')->default(0)->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_hospital');
    }
};
