<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'completed_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->timestamp('completed_at')
                    ->nullable()
                    ->after('checked_in_at')
                    ->comment('เวลาเสร็จสิ้นจริง (เซ็นรับที่โรงกำจัด / ทดสอบจากเว็บ)');
            });
        }
    }

    public function down(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'completed_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('completed_at');
            });
        }
    }
};
