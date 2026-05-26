<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        if (! Schema::hasColumn('tb_transaction', 'hospital_checked_out_at')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->dateTime('hospital_checked_out_at')->nullable()->after('checked_in_at');
            });
        }

        // รายการที่เสร็จก่อนมีฟิลด์นี้ — ถือว่าเช็คเอาท์ รพ. แล้ว
        DB::table('tb_transaction')
            ->whereNotNull('completed_at')
            ->whereNull('hospital_checked_out_at')
            ->update([
                'hospital_checked_out_at' => DB::raw('completed_at'),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_transaction') && Schema::hasColumn('tb_transaction', 'hospital_checked_out_at')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->dropColumn('hospital_checked_out_at');
            });
        }
    }
};
