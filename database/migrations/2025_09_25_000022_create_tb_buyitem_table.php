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
        Schema::create('tb_buyitem', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('buy_no', 50)->comment('เลขที่การซื้อ');
            $table->date('buy_date')->comment('วันที่ซื้อ');
            $table->bigInteger('supplier_id')->comment('รหัสผู้จำหน่าย');
            $table->bigInteger('item_id')->comment('รหัสสินค้า');
            $table->integer('quantity')->comment('จำนวน');
            $table->decimal('unit_price', 10, 2)->comment('ราคาต่อหน่วย');
            $table->decimal('total_price', 15, 2)->comment('ราคารวม');
            $table->string('status', 50)->default('pending')->comment('สถานะการซื้อ');
            $table->text('note')->nullable()->comment('หมายเหตุ');
            $table->bigInteger('created_by')->comment('ผู้สร้าง');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
            
            // Foreign keys - will be added later
            // $table->foreign('supplier_id')->references('id')->on('tb_supplier')->onDelete('cascade');
            // $table->foreign('item_id')->references('id')->on('tb_item_qrcde')->onDelete('cascade');
            
            // Indexes
            $table->index('buy_no');
            $table->index('buy_date');
            $table->index('supplier_id');
            $table->index('item_id');
            $table->index('status');
            $table->index('inactive');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tb_buyitem');
    }
};
