<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_factory_visit')) {
            return;
        }

        Schema::create('tb_factory_visit', function (Blueprint $table) {
            $table->id();
            $table->date('visit_date')->comment('วันที่รับรถเข้าโรงกำจัด');
            $table->unsignedBigInteger('factory_id')->comment('โรงกำจัด');
            $table->unsignedBigInteger('car_id')->comment('รถเก็บขน');
            $table->unsignedBigInteger('driver_id')->nullable()->comment('พนักงานขับ');
            $table->unsignedBigInteger('route_parent_zone_id')->comment('สายงาน (หนึ่งสายต่อ visit)');
            $table->string('status', 32)->default('arrived')->comment('arrived|gross_weighed|unloaded|tare_weighed|pending_approval|approved|closed');
            $table->decimal('gross_weight_kg', 10, 2)->nullable()->comment('ชั่งรถมีของ');
            $table->decimal('tare_weight_kg', 10, 2)->nullable()->comment('ชั่งรถเปล่า');
            $table->decimal('net_weight_kg', 10, 2)->nullable()->comment('gross - tare');
            $table->decimal('sum_tank_weight_kg', 10, 2)->nullable()->comment('รวมน้ำหนักถังจาก dtl');
            $table->decimal('sum_waste_weight_kg', 10, 2)->nullable()->comment('รวมน้ำหนักขยะจาก dtl');
            $table->decimal('weight_delta_kg', 10, 2)->nullable()->comment('net - sum_waste (แสดงอย่างเดียว)');
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('gross_weighed_at')->nullable();
            $table->timestamp('tare_weighed_at')->nullable();
            $table->unsignedBigInteger('weighed_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();

            $table->index(['visit_date', 'route_parent_zone_id', 'status'], 'idx_factory_visit_date_route_status');
            $table->index(['visit_date', 'factory_id', 'car_id'], 'idx_factory_visit_date_factory_car');
        });

        Schema::create('tb_factory_visit_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_visit_id');
            $table->unsignedBigInteger('transaction_id');
            $table->string('approval_status', 16)->default('pending')->comment('pending|approved');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['factory_visit_id', 'transaction_id'], 'uq_factory_visit_transaction');
            $table->index('transaction_id', 'idx_fvt_transaction');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_factory_visit_transaction');
        Schema::dropIfExists('tb_factory_visit');
    }
};
