<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_transaction', 'recurrence_overridden')) {
                $table->boolean('recurrence_overridden')->default(false)->after('recurrence_index')
                    ->comment('แก้ไขเฉพาะรายการแล้ว แตกจาก pattern ชุด');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            if (Schema::hasColumn('tb_transaction', 'recurrence_overridden')) {
                $table->dropColumn('recurrence_overridden');
            }
        });
    }
};
