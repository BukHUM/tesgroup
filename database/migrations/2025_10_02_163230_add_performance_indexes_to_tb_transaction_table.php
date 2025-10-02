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
        Schema::table('tb_transaction', function (Blueprint $table) {
            // Add indexes for better performance - check if they don't exist first
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_car_time')) {
                $table->index(['car_id', 'time_out'], 'idx_transaction_car_time');
            }
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_factory_time')) {
                $table->index(['factory_id', 'time_out'], 'idx_transaction_factory_time');
            }
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_time_out')) {
                $table->index('time_out', 'idx_transaction_time_out');
            }
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_car_id')) {
                $table->index('car_id', 'idx_transaction_car_id');
            }
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_factory_id')) {
                $table->index('factory_id', 'idx_transaction_factory_id');
            }
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_time_factory')) {
                $table->index(['time_out', 'factory_id'], 'idx_transaction_time_factory');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->dropIndex('idx_transaction_car_time');
            $table->dropIndex('idx_transaction_factory_time');
            $table->dropIndex('idx_transaction_time_out');
            $table->dropIndex('idx_transaction_car_id');
            $table->dropIndex('idx_transaction_factory_id');
            $table->dropIndex('idx_transaction_time_factory');
        });
    }
};