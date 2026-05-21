<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_hospital', 'collection_schedule')) {
                $table->json('collection_schedule')->nullable()->after('collection_schedule_note')
                    ->comment('ตารางเวลาเข้าเก็บขน (JSON: วันละหลายช่วงเวลา)');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            if (Schema::hasColumn('tb_hospital', 'collection_schedule')) {
                $table->dropColumn('collection_schedule');
            }
        });
    }
};
