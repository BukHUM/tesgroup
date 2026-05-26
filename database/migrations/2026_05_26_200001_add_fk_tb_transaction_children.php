<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — FK จากรายละเอียด/ลายเซ็น → หัวธุรกรรม (live tables only).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_transaction_dtl')) {
            $this->addFkIfMissing('tb_transaction_dtl', 'transaction_id', 'tb_transaction', 'fk_tx_dtl_transaction');
        }

        if (Schema::hasTable('tb_transaction_sign')) {
            $this->addFkIfMissing('tb_transaction_sign', 'transaction_id', 'tb_transaction', 'fk_tx_sign_transaction');
        }
    }

    public function down(): void
    {
        $this->dropFkIfExists('tb_transaction_sign', 'fk_tx_sign_transaction');
        $this->dropFkIfExists('tb_transaction_dtl', 'fk_tx_dtl_transaction');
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
