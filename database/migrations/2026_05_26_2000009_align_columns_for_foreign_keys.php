<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — จัดชนิดคอลัมน์ FK ให้ตรงกับ bigint unsigned ก่อนเพิ่ม constraint.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_transaction_dtl') && Schema::hasColumn('tb_transaction_dtl', 'transaction_id')) {
            DB::statement('ALTER TABLE tb_transaction_dtl MODIFY transaction_id BIGINT UNSIGNED NOT NULL');
        }

        if (Schema::hasTable('tb_transaction_sign') && Schema::hasColumn('tb_transaction_sign', 'transaction_id')) {
            DB::statement('ALTER TABLE tb_transaction_sign MODIFY transaction_id BIGINT UNSIGNED NOT NULL');
        }

        if (Schema::hasTable('tb_transaction')) {
            foreach (['hospital_id', 'factory_id', 'car_id', 'waste_type_id'] as $col) {
                if (Schema::hasColumn('tb_transaction', $col)) {
                    DB::statement("ALTER TABLE tb_transaction MODIFY {$col} BIGINT UNSIGNED NOT NULL");
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_transaction_dtl') && Schema::hasColumn('tb_transaction_dtl', 'transaction_id')) {
            DB::statement('ALTER TABLE tb_transaction_dtl MODIFY transaction_id BIGINT NOT NULL');
        }

        if (Schema::hasTable('tb_transaction_sign') && Schema::hasColumn('tb_transaction_sign', 'transaction_id')) {
            DB::statement('ALTER TABLE tb_transaction_sign MODIFY transaction_id BIGINT NOT NULL');
        }

        if (Schema::hasTable('tb_transaction')) {
            foreach (['hospital_id', 'factory_id', 'car_id', 'waste_type_id'] as $col) {
                if (Schema::hasColumn('tb_transaction', $col)) {
                    DB::statement("ALTER TABLE tb_transaction MODIFY {$col} INT NOT NULL");
                }
            }
        }
    }
};
