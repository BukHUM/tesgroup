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
        Schema::create('tb_transaction_sign', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('transaction_id')->comment('รหัสรายการหลัก');
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->smallInteger('seq')->comment('ลำดับลายเซ็น');
            $table->string('sign_name', 100)->comment('ชื่อผู้เซ็น');
            $table->string('sign_image', 255)->comment('รูปภาพลายเซ็น');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Foreign keys - will be added later
            // $table->foreign('transaction_id')->references('id')->on('tb_transaction')->onDelete('cascade');
            
            // Indexes
            $table->index('transaction_id');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_sign');
    }
};
