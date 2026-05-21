<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_hospital', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_hospital', 'collection_schedule_strict')) {
                $table->boolean('collection_schedule_strict')
                    ->default(false)
                    ->after('collection_schedule')
                    ->comment('เข้าเก็บตามเวลาที่กำหนดเท่านั้น (ไม่บังคับเลือก)');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tb_hospital', function (Blueprint $table) {
            if (Schema::hasColumn('tb_hospital', 'collection_schedule_strict')) {
                $table->dropColumn('collection_schedule_strict');
            }
        });
    }
};
