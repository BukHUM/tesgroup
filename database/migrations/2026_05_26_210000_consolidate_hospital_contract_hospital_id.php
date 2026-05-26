<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — ใช้ hospital_id เป็นคอลัมน์เดียว (ลบ hos_id ซ้ำ) + FK ไป tb_hospital.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital_contract')) {
            return;
        }

        if (Schema::hasColumn('tb_hospital_contract', 'hos_id')
            && Schema::hasColumn('tb_hospital_contract', 'hospital_id')) {
            DB::statement('
                UPDATE tb_hospital_contract
                SET hospital_id = hos_id
                WHERE (hospital_id IS NULL OR hospital_id = 0) AND hos_id IS NOT NULL AND hos_id > 0
            ');
            DB::statement('
                UPDATE tb_hospital_contract
                SET hos_id = hospital_id
                WHERE (hos_id IS NULL OR hos_id = 0) AND hospital_id IS NOT NULL AND hospital_id > 0
            ');
        }

        if (Schema::hasColumn('tb_hospital_contract', 'hospital_id')) {
            DB::statement('ALTER TABLE tb_hospital_contract MODIFY hospital_id BIGINT UNSIGNED NULL');
        }

        if (Schema::hasColumn('tb_hospital_contract', 'hos_id')) {
            Schema::table('tb_hospital_contract', function (Blueprint $table) {
                $table->dropColumn('hos_id');
            });
        }

        if (Schema::hasTable('tb_hospital') && Schema::hasColumn('tb_hospital_contract', 'hospital_id')) {
            $exists = DB::selectOne("
                SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'tb_hospital_contract'
                  AND CONSTRAINT_NAME = 'fk_hospital_contract_hospital'
                  AND CONSTRAINT_TYPE = 'FOREIGN KEY'
            ");

            if ($exists === null) {
                Schema::table('tb_hospital_contract', function (Blueprint $table) {
                    $table->foreign('hospital_id', 'fk_hospital_contract_hospital')
                        ->references('id')
                        ->on('tb_hospital')
                        ->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital_contract')) {
            return;
        }

        if ($this->foreignKeyExists('fk_hospital_contract_hospital')) {
            Schema::table('tb_hospital_contract', function (Blueprint $table) {
                $table->dropForeign('fk_hospital_contract_hospital');
            });
        }

        if (! Schema::hasColumn('tb_hospital_contract', 'hos_id')) {
            Schema::table('tb_hospital_contract', function (Blueprint $table) {
                $table->bigInteger('hos_id')->nullable()->after('hospital_id');
            });

            DB::statement('UPDATE tb_hospital_contract SET hos_id = hospital_id WHERE hospital_id IS NOT NULL');
        }
    }

    private function foreignKeyExists(string $name): bool
    {
        $row = DB::selectOne("
            SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'tb_hospital_contract'
              AND CONSTRAINT_NAME = ?
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ", [$name]);

        return $row !== null;
    }
};
