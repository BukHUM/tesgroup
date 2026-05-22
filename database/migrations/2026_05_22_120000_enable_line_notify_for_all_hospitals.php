<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tb_hospital')->update(['line_notify_enabled' => true]);
    }

    public function down(): void
    {
        // ไม่ย้อนค่าเดิม — การปิดแจ้งเตือนรายรายถูกถอดออกจากระบบแล้ว
    }
};
