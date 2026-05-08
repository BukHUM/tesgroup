<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for tb_car only. tb_transaction indexes live in
     * 2025_10_02_163230_add_performance_indexes_to_tb_transaction_table.php.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_car')) {
            return;
        }

        Schema::table('tb_car', function (Blueprint $table) {
            if (! Schema::hasIndex('tb_car', 'idx_car_inactive')) {
                $table->index('inactive', 'idx_car_inactive');
            }
            if (! Schema::hasIndex('tb_car', 'idx_car_no')) {
                $table->index('car_no', 'idx_car_no');
            }
            if (! Schema::hasIndex('tb_car', 'idx_car_brand_model')) {
                $table->index(['brand', 'model'], 'idx_car_brand_model');
            }
            if (! Schema::hasIndex('tb_car', 'idx_car_qrcode')) {
                $table->index('qrcode', 'idx_car_qrcode');
            }
            if (! Schema::hasIndex('tb_car', 'idx_car_mile_number')) {
                $table->index('mile_number', 'idx_car_mile_number');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_car')) {
            return;
        }

        Schema::table('tb_car', function (Blueprint $table) {
            if (Schema::hasIndex('tb_car', 'idx_car_inactive')) {
                $table->dropIndex('idx_car_inactive');
            }
            if (Schema::hasIndex('tb_car', 'idx_car_no')) {
                $table->dropIndex('idx_car_no');
            }
            if (Schema::hasIndex('tb_car', 'idx_car_brand_model')) {
                $table->dropIndex('idx_car_brand_model');
            }
            if (Schema::hasIndex('tb_car', 'idx_car_qrcode')) {
                $table->dropIndex('idx_car_qrcode');
            }
            if (Schema::hasIndex('tb_car', 'idx_car_mile_number')) {
                $table->dropIndex('idx_car_mile_number');
            }
        });
    }
};
