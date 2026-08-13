<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * tank_weight เดิม DECIMAL(5,2) รับได้สูงสุด 999.99 กก. — ค่า 1000 กก. ตอนเช็คเอาท์ทำให้ SQLSTATE 1264
 */
return new class extends Migration
{
    private const TABLES = ['tb_transaction_dtl', 'tb_transaction_dtl_archive'];

    public function up(): void
    {
        $this->modifyWeightColumns([
            'tank_weight' => "DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'น้ำหนักถัง (กิโลกรัม)'",
            'waste_weight' => "DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'น้ำหนักมูลฝอย (กิโลกรัม)'",
            'tank_waste_weight' => "DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'น้ำหนักรวมถังและมูลฝอย (กิโลกรัม)'",
        ]);
    }

    public function down(): void
    {
        $this->modifyWeightColumns([
            'tank_weight' => "DECIMAL(5,2) NOT NULL COMMENT 'น้ำหนักถัง (กิโลกรัม)'",
            'waste_weight' => "DECIMAL(7,2) NOT NULL COMMENT 'น้ำหนักมูลฝอย (กิโลกรัม)'",
            'tank_waste_weight' => "DECIMAL(7,2) NOT NULL COMMENT 'น้ำหนักรวมถังและมูลฝอย (กิโลกรัม)'",
        ]);
    }

    /**
     * @param  array<string, string>  $definitions
     */
    private function modifyWeightColumns(array $definitions): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return;
        }

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($definitions as $column => $definition) {
                if (Schema::hasColumn($table, $column)) {
                    DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` {$definition}");
                }
            }
        }
    }
};
