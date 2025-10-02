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
        Schema::create('tb_hospital_contract', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->bigInteger('hospital_id')->comment('รหัสโรงพยาบาล');
            $table->string('contract_no', 50)->comment('เลขที่สัญญา');
            $table->string('contract_name', 255)->comment('ชื่อสัญญา');
            $table->date('start_date')->comment('วันที่เริ่มสัญญา');
            $table->date('end_date')->comment('วันที่สิ้นสุดสัญญา');
            $table->decimal('contract_value', 15, 2)->nullable()->comment('มูลค่าสัญญา');
            $table->string('payment_terms', 255)->nullable()->comment('เงื่อนไขการชำระเงิน');
            $table->text('contract_details')->nullable()->comment('รายละเอียดสัญญา');
            $table->string('status', 50)->default('active')->comment('สถานะสัญญา');
            $table->bigInteger('created_by')->comment('ผู้สร้าง');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Foreign keys - will be added later
            // $table->foreign('hospital_id')->references('id')->on('tb_hospital')->onDelete('cascade');
            
            // Indexes
            $table->index('hospital_id');
            $table->index('contract_no');
            $table->index('status');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_hospital_contract');
    }
};
