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
        Schema::create('tb_itemgroup', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('group_code', 20)->comment('รหัสกลุ่มสินค้า');
            $table->string('group_name', 255)->comment('ชื่อกลุ่มสินค้า');
            $table->text('description')->nullable()->comment('คำอธิบายกลุ่มสินค้า');
            $table->bigInteger('parent_group_id')->nullable()->comment('รหัสกลุ่มสินค้าหลัก');
            $table->integer('sort_order')->default(0)->comment('ลำดับการเรียง');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Foreign keys - will be added later
            // $table->foreign('parent_group_id')->references('id')->on('tb_itemgroup')->onDelete('set null');
            
            // Indexes
            $table->index('group_code');
            $table->index('parent_group_id');
            $table->index('sort_order');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_itemgroup');
    }
};
