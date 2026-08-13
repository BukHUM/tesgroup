<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * เที่ยวที่ 1–5 ต่อวันของคนขับ — ล็อกรถ/ทีมเฉพาะในเที่ยวเดียวกัน
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            if (Schema::hasColumn($tableName, 'trip_no')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedTinyInteger('trip_no')
                    ->default(1)
                    ->after('doc_date')
                    ->comment('เที่ยวที่ในวันเดียวกัน (1–5)');
            });
        }
    }

    public function down(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'trip_no')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('trip_no');
            });
        }
    }
};
