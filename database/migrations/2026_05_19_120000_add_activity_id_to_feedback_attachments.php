<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_feedback_ticket_attachments', function (Blueprint $table) {
            $table->unsignedBigInteger('feedback_ticket_activity_id')
                ->nullable()
                ->after('feedback_ticket_id')
                ->comment('ผูกกับ activity (ข้อความ) ถ้ามี');

            $table->index('feedback_ticket_activity_id', 'fb_attach_activity_idx');
        });
    }

    public function down(): void
    {
        Schema::table('tb_feedback_ticket_attachments', function (Blueprint $table) {
            $table->dropIndex('fb_attach_activity_idx');
            $table->dropColumn('feedback_ticket_activity_id');
        });
    }
};
