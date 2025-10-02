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
        Schema::create('tb_transaction_contract', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('contract_id')->comment('รหัสสัญญา');
            $table->bigInteger('hos_id')->comment('รหัสโรงพยาบาล');
            $table->date('tn_date')->comment('วันที่ทำรายการ');
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->smallInteger('can_use')->default(0)->comment('สามารถใช้งานได้ 0=ไม่สามารถ 1=สามารถ');
            $table->smallInteger('week')->nullable()->comment('สัปดาห์');
            $table->bigInteger('updated_by')->comment('ผู้แก้ไขล่าสุด');
            $table->timestamp('updated_at')->useCurrent()->comment('วันที่แก้ไขล่าสุด');
            $table->bigInteger('created_by')->comment('ผู้สร้าง');
            $table->timestamp('created_at')->useCurrent()->comment('วันที่สร้าง');
            
            // Indexes
            $table->index('contract_id');
            $table->index('hos_id');
            $table->index('tn_date');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_contract');
    }
};