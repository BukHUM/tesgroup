<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ผูกอุปกรณ์ (ถัง/ปริ๊นเตอร์/เครื่องชั่ง/เครื่องแปลงไฟ) กับสายงานที่รับผิดชอบ
     */
    public function up(): void
    {
        $this->createPivotIfMissing('tb_tank_parent_zone', 'tank_id', 'tb_tank_qrcde');
        $this->createPivotIfMissing('tb_printer_parent_zone', 'printer_id', 'tb_printers');
        $this->createPivotIfMissing('tb_scale_parent_zone', 'scale_id', 'tb_scales');
        $this->createPivotIfMissing('tb_inverter_parent_zone', 'inverter_id', 'tb_inverters');

        $this->migrateInverterParentZoneColumn();
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_inverter_parent_zone');
        Schema::dropIfExists('tb_scale_parent_zone');
        Schema::dropIfExists('tb_printer_parent_zone');
        Schema::dropIfExists('tb_tank_parent_zone');
    }

    private function createPivotIfMissing(string $table, string $equipmentKey, string $equipmentTable): void
    {
        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $blueprint) use ($equipmentKey, $equipmentTable) {
            $blueprint->id();
            $blueprint->unsignedBigInteger($equipmentKey)->comment('รหัสอุปกรณ์');
            $blueprint->unsignedBigInteger('parent_zone_id')->comment('รหัสสายงาน (tb_parent_zone ระดับสาย)');
            $blueprint->timestamps();

            $blueprint->unique([$equipmentKey, 'parent_zone_id']);
            $blueprint->foreign($equipmentKey)->references('id')->on($equipmentTable)->cascadeOnDelete();
            $blueprint->foreign('parent_zone_id')->references('id')->on('tb_parent_zone')->cascadeOnDelete();
        });
    }

    private function migrateInverterParentZoneColumn(): void
    {
        if (! Schema::hasTable('tb_inverter_parent_zone') || ! Schema::hasColumn('tb_inverters', 'parent_zone_id')) {
            return;
        }

        $rows = DB::table('tb_inverters')
            ->whereNotNull('parent_zone_id')
            ->where('parent_zone_id', '>', 0)
            ->get(['id', 'parent_zone_id']);

        foreach ($rows as $row) {
            DB::table('tb_inverter_parent_zone')->insertOrIgnore([
                'inverter_id' => $row->id,
                'parent_zone_id' => $row->parent_zone_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
