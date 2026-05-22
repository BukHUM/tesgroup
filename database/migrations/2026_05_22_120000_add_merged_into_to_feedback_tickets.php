<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_feedback_tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('merged_into_id')
                ->nullable()
                ->after('assigned_to')
                ->comment('รวมเข้าเคสหลัก (tb_feedback_tickets.id)');

            $table->index('merged_into_id');
        });
    }

    public function down(): void
    {
        Schema::table('tb_feedback_tickets', function (Blueprint $table) {
            $table->dropIndex(['merged_into_id']);
            $table->dropColumn('merged_into_id');
        });
    }
};
