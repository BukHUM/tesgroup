<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            if (! Schema::hasIndex('tb_transaction', 'idx_transaction_mobile_open')) {
                $table->index(
                    ['inactive', 'completed_at', 'doc_date', 'hospital_id'],
                    'idx_transaction_mobile_open'
                );
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            if (Schema::hasIndex('tb_transaction', 'idx_transaction_mobile_open')) {
                $table->dropIndex('idx_transaction_mobile_open');
            }
        });
    }
};
