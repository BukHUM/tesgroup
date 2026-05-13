<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Restored / imported databases sometimes lose AUTO_INCREMENT on primary keys.
 * MySQL then rejects inserts with: SQLSTATE[HY000]: 1364 Field 'id' doesn't have a default value.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_audit_logs')) {
            return;
        }

        $col = DB::selectOne(
            'SELECT EXTRA FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?',
            ['tb_audit_logs', 'id']
        );

        $extra = $col->EXTRA ?? '';
        if (stripos($extra, 'auto_increment') !== false) {
            return;
        }

        DB::statement(
            'ALTER TABLE `tb_audit_logs` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT'
        );
    }

    public function down(): void
    {
        //
    }
};
