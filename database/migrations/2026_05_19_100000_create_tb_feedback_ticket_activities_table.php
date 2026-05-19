<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_feedback_ticket_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_ticket_id');
            $table->unsignedBigInteger('user_id')->nullable()->comment('ผู้ดำเนินการ (null = ระบบ)');
            $table->string('type', 30)->comment('created|comment|status_changed|attachment_added');
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['feedback_ticket_id', 'created_at'], 'fb_ticket_activities_ticket_created_idx');
            $table->foreign('feedback_ticket_id')
                ->references('id')
                ->on('tb_feedback_tickets')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_feedback_ticket_activities');
    }
};
