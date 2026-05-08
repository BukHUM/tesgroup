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
        if (!Schema::hasTable('tb_transaction')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            // Speed up dashboard aggregates + alerts (inactive + doc_date + time_out).
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_inactive_timeout_docdate')) {
                $table->index(['inactive', 'time_out', 'doc_date'], 'idx_transaction_inactive_timeout_docdate');
            }

            // Speed up "recent activities" query (inactive + updated_at).
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_inactive_updated_at')) {
                $table->index(['inactive', 'updated_at'], 'idx_transaction_inactive_updated_at');
            }

            // Speed up transactions list default filter (doc_date range + sort by created_at).
            if (!Schema::hasIndex('tb_transaction', 'idx_transaction_docdate_inactive_created_at')) {
                $table->index(['doc_date', 'inactive', 'created_at'], 'idx_transaction_docdate_inactive_created_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('tb_transaction')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_inactive_timeout_docdate')) {
                $table->dropIndex('idx_transaction_inactive_timeout_docdate');
            }
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_inactive_updated_at')) {
                $table->dropIndex('idx_transaction_inactive_updated_at');
            }
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_docdate_inactive_created_at')) {
                $table->dropIndex('idx_transaction_docdate_inactive_created_at');
            }
        });
    }
};

