<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Telescope inserts rows without `sequence`; MySQL requires it to be AUTO_INCREMENT.
 * Some servers had `sequence` NOT NULL without auto_increment (manual table / bad import) → HY000 1364 on terminate().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('telescope_entries') || ! Schema::hasColumn('telescope_entries', 'sequence')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement('ALTER TABLE `telescope_entries` MODIFY `sequence` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    public function down(): void
    {
        // ไม่ย้อนรูปแบบคอลัมน์ — การย้อนอาจทำให้ข้อมูล/คีย์ไม่สอดคล้อง
    }
};
