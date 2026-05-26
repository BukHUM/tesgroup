<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5.1 — FK ประเภทโรงพยาบาล (คงคอลัมน์ hospital_type string ช่วงเปลี่ยน).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital') || Schema::hasColumn('tb_hospital', 'hospital_type_id')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            $table->unsignedBigInteger('hospital_type_id')
                ->nullable()
                ->after('hospital_type')
                ->comment('FK → tb_hospital_type.id');
            $table->index('hospital_type_id', 'idx_hospital_type_id');
        });

        if (! Schema::hasTable('tb_hospital_type')) {
            return;
        }

        $this->ensureLookupRowsFromHospitalStrings();
        $this->backfillHospitalTypeIds();

        Schema::table('tb_hospital', function (Blueprint $table) {
            $table->foreign('hospital_type_id', 'fk_hospital_hospital_type')
                ->references('id')
                ->on('tb_hospital_type')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital') || ! Schema::hasColumn('tb_hospital', 'hospital_type_id')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            $table->dropForeign('fk_hospital_hospital_type');
            $table->dropIndex('idx_hospital_type_id');
            $table->dropColumn('hospital_type_id');
        });
    }

    private function ensureLookupRowsFromHospitalStrings(): void
    {
        $names = DB::table('tb_hospital')
            ->whereNotNull('hospital_type')
            ->where('hospital_type', '!=', '')
            ->distinct()
            ->pluck('hospital_type');

        $existing = DB::table('tb_hospital_type')->pluck('type_name')->all();
        $now = now();

        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '' || in_array($name, $existing, true)) {
                continue;
            }
            DB::table('tb_hospital_type')->insert([
                'inactive' => 0,
                'type_name' => $name,
                'update_by' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $existing[] = $name;
        }
    }

    private function backfillHospitalTypeIds(): void
    {
        DB::statement('
            UPDATE tb_hospital h
            INNER JOIN tb_hospital_type t ON t.type_name = h.hospital_type
            SET h.hospital_type_id = t.id
            WHERE h.hospital_type IS NOT NULL
              AND h.hospital_type != ""
              AND h.hospital_type_id IS NULL
        ');
    }
};
