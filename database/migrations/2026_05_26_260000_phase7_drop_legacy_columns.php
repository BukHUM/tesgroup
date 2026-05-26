<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 7 — ลบคอลัมน์/ตาราง legacy หลังย้ายไป junction / FK แล้ว.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const TX_TABLES = ['tb_transaction', 'tb_transaction_archive'];

    /** @var list<string> */
    private const DTL_TABLES = ['tb_transaction_dtl', 'tb_transaction_dtl_archive'];

    public function up(): void
    {
        foreach (self::TX_TABLES as $table) {
            $this->dropColumnsIfExist($table, [
                'tank_ids',
                'worker_id1',
                'worker_id2',
                'worker_id3',
                'worker_id4',
                'worker_id5',
            ]);
        }

        foreach (self::DTL_TABLES as $table) {
            $this->dropQrcodeIndexAndColumn($table);
        }

        if (Schema::hasTable('tb_hospital') && Schema::hasColumn('tb_hospital', 'hospital_type')) {
            Schema::table('tb_hospital', function (Blueprint $table) {
                $table->dropColumn('hospital_type');
            });
        }

        if (Schema::hasTable('tb_tank_qrcde')) {
            $this->dropColumnsIfExist('tb_tank_qrcde', ['material', 'color']);
        }

        DB::statement('DROP VIEW IF EXISTS vw_transaction_emp_all');
        Schema::dropIfExists('tb_transaction_emp_archive');
        Schema::dropIfExists('tb_transaction_emp');
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_transaction_emp')) {
            Schema::create('tb_transaction_emp', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tn_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('update_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('tb_transaction_emp') && Schema::hasTable('tb_transaction')) {
            DB::statement('CREATE TABLE IF NOT EXISTS tb_transaction_emp_archive LIKE tb_transaction_emp');
            DB::statement('
                CREATE OR REPLACE VIEW vw_transaction_emp_all AS
                SELECT * FROM tb_transaction_emp
                UNION ALL
                SELECT * FROM tb_transaction_emp_archive
            ');
        }

        foreach (self::TX_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $table) {
                if (! Schema::hasColumn($table->getTable(), 'tank_ids')) {
                    $table->string('tank_ids', 50)->nullable();
                }
                foreach (range(1, 5) as $n) {
                    $col = 'worker_id'.$n;
                    if (! Schema::hasColumn($table->getTable(), $col)) {
                        $table->unsignedBigInteger($col)->nullable();
                    }
                }
            });
        }

        foreach (self::DTL_TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'qrcode')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->string('qrcode', 50)->nullable();
                });
            }
        }

        if (Schema::hasTable('tb_hospital') && ! Schema::hasColumn('tb_hospital', 'hospital_type')) {
            Schema::table('tb_hospital', function (Blueprint $table) {
                $table->string('hospital_type', 50)->nullable();
            });
        }

        if (Schema::hasTable('tb_tank_qrcde')) {
            Schema::table('tb_tank_qrcde', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_tank_qrcde', 'material')) {
                    $table->string('material', 100)->nullable();
                }
                if (! Schema::hasColumn('tb_tank_qrcde', 'color')) {
                    $table->string('color', 50)->nullable();
                }
            });
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function dropColumnsIfExist(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $toDrop = array_values(array_filter(
            $columns,
            fn (string $col) => Schema::hasColumn($table, $col),
        ));

        if ($toDrop === []) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($toDrop) {
            $blueprint->dropColumn($toDrop);
        });
    }

    private function dropQrcodeIndexAndColumn(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'qrcode')) {
            return;
        }

        if (Schema::hasIndex($table, 'idx_transaction_dtl_qrcode_inactive')) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropIndex('idx_transaction_dtl_qrcode_inactive');
            });
        }

        Schema::table($table, function (Blueprint $blueprint) {
            $blueprint->dropColumn('qrcode');
        });
    }
};
