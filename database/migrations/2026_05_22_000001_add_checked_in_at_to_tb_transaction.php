<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'checked_in_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->timestamp('checked_in_at')
                    ->nullable()
                    ->after('time_out')
                    ->comment('เวลาเช็คอินจริงจากมือถือ (เริ่มดำเนินการ)');
            });
        }
    }

    public function down(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'checked_in_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('checked_in_at');
            });
        }
    }
};
