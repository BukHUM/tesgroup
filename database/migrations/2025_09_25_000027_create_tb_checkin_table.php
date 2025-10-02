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
        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->bigInteger('user_id')->comment('รหัสผู้ใช้');
            $table->bigInteger('transaction_id')->nullable()->comment('รหัสรายการ');
            $table->string('checkin_type', 50)->comment('ประเภทการเช็คอิน');
            $table->timestamp('checkin_time')->comment('เวลาการเช็คอิน');
            $table->string('location', 255)->nullable()->comment('ตำแหน่งที่เช็คอิน');
            $table->decimal('latitude', 10, 8)->nullable()->comment('ละติจูด');
            $table->decimal('longitude', 11, 8)->nullable()->comment('ลองจิจูด');
            $table->string('note', 255)->nullable()->comment('หมายเหตุ');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Foreign keys - will be added later
            // $table->foreign('user_id')->references('id')->on('tb_user')->onDelete('cascade');
            // $table->foreign('transaction_id')->references('id')->on('tb_transaction')->onDelete('set null');
            
            // Indexes
            $table->index('user_id');
            $table->index('transaction_id');
            $table->index('checkin_time');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_checkin');
    }
};
