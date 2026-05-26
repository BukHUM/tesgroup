<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — FK หัวธุรกรรม → master (hospital, factory, car, waste_type).
 * รัน 2026_05_26_200000_fix_transaction_car_id_zero_for_fk ก่อน.
 */
return new class extends Migration
{
    /** @var list<array{column: string, ref: string, name: string}> */
    private const FOREIGN_KEYS = [
        ['column' => 'hospital_id', 'ref' => 'tb_hospital', 'name' => 'fk_tx_hospital'],
        ['column' => 'factory_id', 'ref' => 'tb_factory', 'name' => 'fk_tx_factory'],
        ['column' => 'car_id', 'ref' => 'tb_car', 'name' => 'fk_tx_car'],
        ['column' => 'waste_type_id', 'ref' => 'tb_waste_type', 'name' => 'fk_tx_waste_type'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        foreach (self::FOREIGN_KEYS as $fk) {
            if (! Schema::hasTable($fk['ref']) || ! Schema::hasColumn('tb_transaction', $fk['column'])) {
                continue;
            }

            $this->addFkIfMissing('tb_transaction', $fk['column'], $fk['ref'], $fk['name']);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::FOREIGN_KEYS) as $fk) {
            $this->dropFkIfExists('tb_transaction', $fk['name']);
        }
    }

    private function addFkIfMissing(
        string $table,
        string $column,
        string $referencedTable,
        string $constraintName,
    ): void {
        if ($this->foreignKeyExists($table, $constraintName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $constraintName) {
            $blueprint->foreign($column, $constraintName)
                ->references('id')
                ->on($referencedTable)
                ->restrictOnDelete();
        });
    }

    private function dropFkIfExists(string $table, string $constraintName): void
    {
        if (! Schema::hasTable($table) || ! $this->foreignKeyExists($table, $constraintName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($constraintName) {
            $blueprint->dropForeign($constraintName);
        });
    }

    private function foreignKeyExists(string $table, string $constraintName): bool
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();

        $row = $connection->selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$database, $table, $constraintName, 'FOREIGN KEY']
        );

        return $row !== null;
    }
};
