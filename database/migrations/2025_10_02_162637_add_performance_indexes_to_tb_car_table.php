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
        Schema::table('tb_car', function (Blueprint $table) {
            // Add indexes for better performance
            $table->index('inactive', 'idx_car_inactive');
            $table->index('car_no', 'idx_car_no');
            $table->index(['brand', 'model'], 'idx_car_brand_model');
            $table->index('qrcode', 'idx_car_qrcode');
            $table->index('mile_number', 'idx_car_mile_number');
        });

        // Add indexes for transaction table if it exists
        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->index(['car_id', 'time_out'], 'idx_transaction_car_time');
                $table->index(['factory_id', 'time_out'], 'idx_transaction_factory_time');
                $table->index('time_out', 'idx_transaction_time_out');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tb_car', function (Blueprint $table) {
            $table->dropIndex('idx_car_inactive');
            $table->dropIndex('idx_car_no');
            $table->dropIndex('idx_car_brand_model');
            $table->dropIndex('idx_car_qrcode');
            $table->dropIndex('idx_car_mile_number');
        });

        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->dropIndex('idx_transaction_car_time');
                $table->dropIndex('idx_transaction_factory_time');
                $table->dropIndex('idx_transaction_time_out');
            });
        }
    }
};