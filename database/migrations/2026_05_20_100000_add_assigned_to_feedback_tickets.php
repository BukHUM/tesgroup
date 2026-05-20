<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_feedback_tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_feedback_tickets', 'assigned_to')) {
                $table->unsignedBigInteger('assigned_to')
                    ->nullable()
                    ->after('updated_by')
                    ->comment('ผู้รับผิดชอบดำเนินการ (ต้องมีสิทธิ์ feedback_tickets)');

                $table->index('assigned_to');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tb_feedback_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tb_feedback_tickets', 'assigned_to')) {
                $table->dropIndex(['assigned_to']);
                $table->dropColumn('assigned_to');
            }
        });
    }
};
