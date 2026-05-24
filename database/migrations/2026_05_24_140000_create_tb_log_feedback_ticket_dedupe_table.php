<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_log_feedback_ticket_dedupe', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint', 64)->unique();
            $table->unsignedBigInteger('feedback_ticket_id');
            $table->string('log_level', 20);
            $table->string('log_file', 255)->nullable();
            $table->text('log_summary')->nullable();
            $table->timestamp('last_triggered_at');
            $table->timestamps();

            $table->index('last_triggered_at');
            $table->foreign('feedback_ticket_id')
                ->references('id')
                ->on('tb_feedback_tickets')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_log_feedback_ticket_dedupe');
    }
};
