<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6 — ลบ index ที่ซ้อนกับ composite (doc_date, inactive, created_at).
 *
 * คง idx_transaction_time_out และ factory/hospital composites — ใช้ filter คนละแบบ
 */
return new class extends Migration
{
    /** @var list<string> */
    private const TABLES = ['tb_transaction', 'tb_transaction_archive'];

    private const REDUNDANT_INDEX = 'idx_transaction_date_inactive';

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (! Schema::hasIndex($table, self::REDUNDANT_INDEX)) {
                continue;
            }

            if (! Schema::hasIndex($table, 'idx_transaction_docdate_inactive_created_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (Schema::hasIndex($table, self::REDUNDANT_INDEX)) {
                    $blueprint->dropIndex(self::REDUNDANT_INDEX);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (! Schema::hasIndex($table, self::REDUNDANT_INDEX)) {
                    $blueprint->index(['doc_date', 'inactive'], self::REDUNDANT_INDEX);
                }
            });
        }
    }
};
