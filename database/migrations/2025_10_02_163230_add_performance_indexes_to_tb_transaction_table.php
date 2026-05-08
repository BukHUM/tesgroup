<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Single-column car_id / factory_id indexes removed: leftmost columns on
     * (car_id, time_out), (car_id, doc_date), (factory_id, time_out), (factory_id, doc_date)
     * already serve equality predicates on those IDs (InnoDB).
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            if (! Schema::hasIndex('tb_transaction', 'idx_transaction_car_time')) {
                $table->index(['car_id', 'time_out'], 'idx_transaction_car_time');
            }
            if (! Schema::hasIndex('tb_transaction', 'idx_transaction_factory_time')) {
                $table->index(['factory_id', 'time_out'], 'idx_transaction_factory_time');
            }
            if (! Schema::hasIndex('tb_transaction', 'idx_transaction_time_out')) {
                $table->index('time_out', 'idx_transaction_time_out');
            }
            if (! Schema::hasIndex('tb_transaction', 'idx_transaction_time_factory')) {
                $table->index(['time_out', 'factory_id'], 'idx_transaction_time_factory');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_car_time')) {
                $table->dropIndex('idx_transaction_car_time');
            }
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_factory_time')) {
                $table->dropIndex('idx_transaction_factory_time');
            }
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_time_out')) {
                $table->dropIndex('idx_transaction_time_out');
            }
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_time_factory')) {
                $table->dropIndex('idx_transaction_time_factory');
            }
        });
    }
};
