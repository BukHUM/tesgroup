<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — แทนที่ car_id=0 ด้วยรถ sentinel เพื่อให้เพิ่ม FK ได้ (ดู docs/PLAN_DATABASE_SCHEMA_MIGRATION.md).
 */
return new class extends Migration
{
    private const SENTINEL_CAR_NO = 'N/A-SYSTEM';

    public function up(): void
    {
        if (! Schema::hasTable('tb_car') || ! Schema::hasTable('tb_transaction')) {
            return;
        }

        $sentinelId = DB::table('tb_car')->where('car_no', self::SENTINEL_CAR_NO)->value('id');

        if ($sentinelId === null) {
            $sentinelId = DB::table('tb_car')->insertGetId([
                'inactive' => 1,
                'car_no' => self::SENTINEL_CAR_NO,
                'note' => 'รถ placeholder สำหรับรายการเก่าที่ car_id=0 (สร้างโดย migration)',
                'car_approve_act' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('tb_transaction')
            ->where('car_id', 0)
            ->update(['car_id' => $sentinelId]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_car') || ! Schema::hasTable('tb_transaction')) {
            return;
        }

        $sentinelId = DB::table('tb_car')->where('car_no', self::SENTINEL_CAR_NO)->value('id');

        if ($sentinelId === null) {
            return;
        }

        DB::table('tb_transaction')
            ->where('car_id', $sentinelId)
            ->update(['car_id' => 0]);

        DB::table('tb_car')->where('id', $sentinelId)->where('car_no', self::SENTINEL_CAR_NO)->delete();
    }
};
