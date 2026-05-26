<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5.2 — FK วัสดุ/สีถัง (คงคอลัมน์ material, color string ช่วงเปลี่ยน).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            return;
        }

        if (! Schema::hasColumn('tb_tank_qrcde', 'material_option_id')) {
            Schema::table('tb_tank_qrcde', function (Blueprint $table) {
                $table->unsignedBigInteger('material_option_id')
                    ->nullable()
                    ->after('material')
                    ->comment('FK → tb_tank_option (material)');
                $table->unsignedBigInteger('color_option_id')
                    ->nullable()
                    ->after('color')
                    ->comment('FK → tb_tank_option (color)');
                $table->index('material_option_id', 'idx_tank_material_option');
                $table->index('color_option_id', 'idx_tank_color_option');
            });
        }

        if (! Schema::hasTable('tb_tank_option')) {
            return;
        }

        $this->ensureTankOptionsFromColumns('material', 'material');
        $this->ensureTankOptionsFromColumns('color', 'color');
        $this->backfillTankOptionId('material', 'material_option_id');
        $this->backfillTankOptionId('color', 'color_option_id');

        Schema::table('tb_tank_qrcde', function (Blueprint $table) {
            if (Schema::hasColumn('tb_tank_qrcde', 'material_option_id')) {
                $table->foreign('material_option_id', 'fk_tank_material_option')
                    ->references('id')
                    ->on('tb_tank_option')
                    ->nullOnDelete();
            }
            if (Schema::hasColumn('tb_tank_qrcde', 'color_option_id')) {
                $table->foreign('color_option_id', 'fk_tank_color_option')
                    ->references('id')
                    ->on('tb_tank_option')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            return;
        }

        Schema::table('tb_tank_qrcde', function (Blueprint $table) {
            if (Schema::hasColumn('tb_tank_qrcde', 'material_option_id')) {
                $table->dropForeign('fk_tank_material_option');
            }
            if (Schema::hasColumn('tb_tank_qrcde', 'color_option_id')) {
                $table->dropForeign('fk_tank_color_option');
            }
            if (Schema::hasColumn('tb_tank_qrcde', 'material_option_id')) {
                $table->dropIndex('idx_tank_material_option');
                $table->dropColumn('material_option_id');
            }
            if (Schema::hasColumn('tb_tank_qrcde', 'color_option_id')) {
                $table->dropIndex('idx_tank_color_option');
                $table->dropColumn('color_option_id');
            }
        });
    }

    private function ensureTankOptionsFromColumns(string $column, string $optionType): void
    {
        $names = DB::table('tb_tank_qrcde')
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->pluck($column);

        $now = now();

        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $exists = DB::table('tb_tank_option')
                ->where('option_type', $optionType)
                ->where('name', $name)
                ->exists();

            if (! $exists) {
                DB::table('tb_tank_option')->insert([
                    'option_type' => $optionType,
                    'name' => $name,
                    'inactive' => 0,
                    'update_by' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function backfillTankOptionId(string $column, string $fkColumn): void
    {
        $optionType = $column === 'material' ? 'material' : 'color';

        DB::statement("
            UPDATE tb_tank_qrcde tank
            INNER JOIN tb_tank_option o
                ON o.option_type = ?
                AND o.name = tank.{$column}
            SET tank.{$fkColumn} = o.id
            WHERE tank.{$column} IS NOT NULL
              AND tank.{$column} != ''
              AND tank.{$fkColumn} IS NULL
        ", [$optionType]);
    }
};
