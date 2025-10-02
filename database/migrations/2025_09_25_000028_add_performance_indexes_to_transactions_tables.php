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
        // Add performance indexes to tb_transaction table
        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->index(['doc_date', 'inactive'], 'idx_transaction_date_inactive');
                $table->index(['hospital_id', 'doc_date'], 'idx_transaction_hospital_date');
                $table->index(['factory_id', 'doc_date'], 'idx_transaction_factory_date');
                $table->index(['waste_type_id', 'doc_date'], 'idx_transaction_waste_type_date');
                $table->index(['car_id', 'doc_date'], 'idx_transaction_car_date');
                $table->index(['created_by', 'doc_date'], 'idx_transaction_created_by_date');
                $table->index(['ref_no'], 'idx_transaction_ref_no');
            });
        }

        // Add performance indexes to tb_transaction_dtl table
        if (Schema::hasTable('tb_transaction_dtl')) {
            Schema::table('tb_transaction_dtl', function (Blueprint $table) {
                $table->index(['transaction_id', 'inactive'], 'idx_transaction_dtl_transaction_inactive');
                $table->index(['waste_type_id', 'inactive'], 'idx_transaction_dtl_waste_type_inactive');
                $table->index(['qr_id', 'inactive'], 'idx_transaction_dtl_qr_inactive');
                $table->index(['qrcode', 'inactive'], 'idx_transaction_dtl_qrcode_inactive');
                $table->index(['is_scan', 'inactive'], 'idx_transaction_dtl_scan_inactive');
            });
        }

        // Add performance indexes to tb_transaction_sign table
        if (Schema::hasTable('tb_transaction_sign')) {
            Schema::table('tb_transaction_sign', function (Blueprint $table) {
                $table->index(['transaction_id', 'inactive'], 'idx_transaction_sign_transaction_inactive');
                $table->index(['sign_name', 'inactive'], 'idx_transaction_sign_name_inactive');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop performance indexes from tb_transaction table
        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->dropIndex('idx_transaction_date_inactive');
                $table->dropIndex('idx_transaction_hospital_date');
                $table->dropIndex('idx_transaction_factory_date');
                $table->dropIndex('idx_transaction_waste_type_date');
                $table->dropIndex('idx_transaction_car_date');
                $table->dropIndex('idx_transaction_created_by_date');
                $table->dropIndex('idx_transaction_ref_no');
            });
        }

        // Drop performance indexes from tb_transaction_dtl table
        if (Schema::hasTable('tb_transaction_dtl')) {
            Schema::table('tb_transaction_dtl', function (Blueprint $table) {
                $table->dropIndex('idx_transaction_dtl_transaction_inactive');
                $table->dropIndex('idx_transaction_dtl_waste_type_inactive');
                $table->dropIndex('idx_transaction_dtl_qr_inactive');
                $table->dropIndex('idx_transaction_dtl_qrcode_inactive');
                $table->dropIndex('idx_transaction_dtl_scan_inactive');
            });
        }

        // Drop performance indexes from tb_transaction_sign table
        if (Schema::hasTable('tb_transaction_sign')) {
            Schema::table('tb_transaction_sign', function (Blueprint $table) {
                $table->dropIndex('idx_transaction_sign_transaction_inactive');
                $table->dropIndex('idx_transaction_sign_name_inactive');
            });
        }
    }
};
