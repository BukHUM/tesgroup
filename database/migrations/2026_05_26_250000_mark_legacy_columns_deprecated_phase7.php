<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 7 (ขั้นแรก) — mark คอลัมน์ legacy ด้วย COMMENT เท่านั้น (ยังไม่ DROP).
 *
 * ลบคอลัมน์จริงเมื่อ mobile/API หยุดอ่าน string columns แล้ว (ดู PLAN Phase 7).
 */
return new class extends Migration
{
    public function up(): void
    {
        $dep = 'DEPRECATED — see docs/PLAN_DATABASE_SCHEMA_MIGRATION.md Phase 7';

        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $this->commentColumn($table, 'tank_ids', $dep);
            foreach (range(1, 5) as $n) {
                $this->commentColumn($table, 'worker_id'.$n, $dep.'; use tb_transaction_worker');
            }
        }

        if (Schema::hasTable('tb_hospital') && Schema::hasColumn('tb_hospital', 'hospital_type')) {
            $this->commentColumn('tb_hospital', 'hospital_type', $dep.'; use hospital_type_id');
        }

        if (Schema::hasTable('tb_tank_qrcde')) {
            $this->commentColumn('tb_tank_qrcde', 'material', $dep.'; use material_option_id');
            $this->commentColumn('tb_tank_qrcde', 'color', $dep.'; use color_option_id');
        }

        if (Schema::hasTable('tb_transaction_dtl') && Schema::hasColumn('tb_transaction_dtl', 'qrcode')) {
            $this->commentColumn('tb_transaction_dtl', 'qrcode', $dep.'; prefer qr_id / tank join');
        }
    }

    public function down(): void
    {
        // best-effort restore empty comment — ไม่เก็บ comment เดิม
        $restore = [
            'tb_transaction' => [
                'tank_ids' => 'รหัสถัง (CSV)',
                'worker_id1' => 'พนักงาน 1',
            ],
        ];

        foreach ($restore as $table => $cols) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($cols as $col => $comment) {
                if (Schema::hasColumn($table, $col)) {
                    $this->commentColumn($table, $col, $comment);
                }
            }
        }
    }

    private function commentColumn(string $table, string $column, string $comment): void
    {
        if (! Schema::hasColumn($table, $column)) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return;
        }

        $row = DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?',
            [$table, $column]
        );

        if ($row === null) {
            return;
        }

        $type = $row->COLUMN_TYPE;
        $nullable = strtoupper((string) $row->IS_NULLABLE) === 'YES';
        $nullSql = $nullable ? 'NULL' : 'NOT NULL';
        $defaultSql = $this->defaultClauseForModify($row->COLUMN_DEFAULT, $nullable);

        $escaped = str_replace("'", "''", $comment);
        DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` {$type} {$nullSql}{$defaultSql} COMMENT '{$escaped}'");
    }

    private function defaultClauseForModify(mixed $default, bool $nullable): string
    {
        if ($default === null) {
            return $nullable ? ' DEFAULT NULL' : '';
        }

        $asString = (string) $default;
        if (strtoupper($asString) === 'NULL') {
            return $nullable ? ' DEFAULT NULL' : '';
        }

        if (is_numeric($asString)) {
            return ' DEFAULT '.$asString;
        }

        if (in_array(strtoupper($asString), ['CURRENT_TIMESTAMP'], true)) {
            return ' DEFAULT '.$asString;
        }

        return " DEFAULT '".str_replace("'", "''", $asString)."'";
    }
};
