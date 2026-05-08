<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Removes single-column indexes superseded by composites added in earlier migrations
 * (see 2025_10_02_163230 — idx_transaction_car_id / idx_transaction_factory_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_car_id')) {
                $table->dropIndex('idx_transaction_car_id');
            }
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_factory_id')) {
                $table->dropIndex('idx_transaction_factory_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            if (! Schema::hasIndex('tb_transaction', 'idx_transaction_car_id')) {
                $table->index('car_id', 'idx_transaction_car_id');
            }
            if (! Schema::hasIndex('tb_transaction', 'idx_transaction_factory_id')) {
                $table->index('factory_id', 'idx_transaction_factory_id');
            }
        });
    }
};
