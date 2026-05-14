<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_feedback_ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_ticket_id');
            $table->string('disk', 32)->default('public');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->timestamps();

            $table->foreign('feedback_ticket_id')
                ->references('id')
                ->on('tb_feedback_tickets')
                ->cascadeOnDelete();

            $table->index('feedback_ticket_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_feedback_ticket_attachments');
    }
};
