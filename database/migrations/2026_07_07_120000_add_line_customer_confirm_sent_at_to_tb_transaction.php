<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tb_transaction', 'line_customer_confirm_sent_at')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->timestamp('line_customer_confirm_sent_at')
                    ->nullable()
                    ->after('line_hospital_checkout_sent_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_transaction') && Schema::hasColumn('tb_transaction', 'line_customer_confirm_sent_at')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->dropColumn('line_customer_confirm_sent_at');
            });
        }
    }
};
