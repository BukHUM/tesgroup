<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * กระดิ่งแจ้งเตือนบนเว็บเก็บแค่ 3 วัน — ลดขนาด tb_notifications
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_app_settings')) {
            return;
        }

        $key = 'in_app_notification_retention_days';
        $now = now();

        if (DB::table('tb_app_settings')->where('key', $key)->exists()) {
            DB::table('tb_app_settings')->where('key', $key)->update([
                'value' => '3',
                'updated_at' => $now,
            ]);
        } else {
            DB::table('tb_app_settings')->insert([
                'key' => $key,
                'value' => '3',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_app_settings')) {
            return;
        }

        DB::table('tb_app_settings')
            ->where('key', 'in_app_notification_retention_days')
            ->update([
                'value' => '30',
                'updated_at' => now(),
            ]);
    }
};
