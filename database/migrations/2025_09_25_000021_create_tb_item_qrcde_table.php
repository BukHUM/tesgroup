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
        Schema::create('tb_item_qrcde', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('item_code', 50)->comment('รหัสสินค้า');
            $table->string('item_name', 255)->comment('ชื่อสินค้า');
            $table->string('qrcode', 50)->nullable()->comment('รหัส QR Code');
            $table->string('barcode', 50)->nullable()->comment('รหัสบาร์โค้ด');
            $table->bigInteger('item_group_id')->nullable()->comment('รหัสกลุ่มสินค้า');
            $table->decimal('price', 10, 2)->nullable()->comment('ราคา');
            $table->string('unit', 20)->nullable()->comment('หน่วย');
            $table->text('description')->nullable()->comment('คำอธิบายสินค้า');
            $table->string('image_path', 255)->nullable()->comment('เส้นทางรูปภาพ');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Foreign keys - will be added later
            // $table->foreign('item_group_id')->references('id')->on('tb_itemgroup')->onDelete('set null');
            
            // Indexes
            $table->index('item_code');
            $table->index('qrcode');
            $table->index('barcode');
            $table->index('item_group_id');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_item_qrcde');
    }
};
