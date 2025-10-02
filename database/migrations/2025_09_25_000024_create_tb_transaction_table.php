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
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->date('doc_date')->comment('วันที่ทำรายการ');
            $table->string('ref_no', 25)->nullable()->comment('เลขที่อ้างอิง');
            $table->integer('hospital_id')->comment('รหัสโรงพยาบาล');
            $table->integer('factory_id')->comment('รหัสโรงกำจัดมูลฝอย');
            $table->integer('driver_id')->comment('รหัสคนขับรถ');
            $table->integer('worker_id1')->nullable()->comment('รหัสพนักงานคนที่ 1');
            $table->integer('worker_id2')->nullable()->comment('รหัสพนักงานคนที่ 2');
            $table->integer('worker_id3')->nullable()->comment('รหัสพนักงานคนที่ 3');
            $table->integer('worker_id4')->nullable()->comment('รหัสพนักงานคนที่ 4');
            $table->integer('worker_id5')->nullable()->comment('รหัสพนักงานคนที่ 5');
            $table->integer('car_id')->comment('รหัสรถ');
            $table->integer('waste_type_id')->comment('รหัสประเภทมูลฝอย');
            $table->string('tank_ids', 50)->nullable()->comment('รหัสถังที่ใช้ (คั่นด้วยจุลภาค)');
            $table->string('note', 255)->nullable()->comment('หมายเหตุ');
            $table->bigInteger('ref_transaction_id')->nullable()->comment('รหัสรายการอ้างอิง');
            $table->integer('created_by')->comment('ผู้สร้างรายการ');
            $table->integer('request_edit_by')->nullable()->comment('ผู้ขอแก้ไข');
            $table->integer('approve_edit_by')->nullable()->comment('ผู้อนุมัติการแก้ไข');
            $table->integer('edit_by')->nullable()->comment('ผู้แก้ไข');
            $table->bigInteger('new_transaction_id')->nullable()->comment('รหัสรายการใหม่หลังแก้ไข');
            $table->timestamps();
            $table->string('time_in', 6)->nullable()->comment('เวลาขาเข้า (HHMMSS)');
            $table->string('time_out', 6)->nullable()->comment('เวลาขาออก (HHMMSS)');
            $table->char('tankcar', 1)->default('N')->comment('รถถัง Y=ใช่ N=ไม่ใช่');
            $table->integer('qty')->default(0)->comment('จำนวน');
            $table->bigInteger('plan_id')->nullable()->comment('รหัสแผน');
            $table->string('plan_group', 20)->nullable()->comment('กลุ่มแผน');
            $table->integer('contract_id')->nullable()->comment('รหัสสัญญา');
            $table->integer('tn_contract_id')->nullable()->comment('รหัสสัญญา TN');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_transaction');
    }
};
