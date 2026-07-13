<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            if (Schema::hasColumn($tableName, 'line_customer_confirmed_sent_at')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $after = Schema::hasColumn($tableName, 'line_customer_confirm_sent_at')
                    ? 'line_customer_confirm_sent_at'
                    : null;

                $column = $table->timestamp('line_customer_confirmed_sent_at')->nullable();
                if ($after !== null) {
                    $column->after($after);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            if (! Schema::hasColumn($tableName, 'line_customer_confirmed_sent_at')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('line_customer_confirmed_sent_at');
            });
        }
    }
};
