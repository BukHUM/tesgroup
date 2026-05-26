<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_feedback_tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('ผู้แจ้ง (tb_user.id)');
            $table->string('type', 64)->comment('bug|feature|customer_satisfaction');
            $table->string('subject', 255);
            $table->text('body');
            $table->string('status', 30)->default('pending')->comment('pending|in_progress|closed');
            $table->string('page_url', 500)->nullable();
            $table->string('priority', 20)->default('normal')->comment('low|normal|high');
            $table->text('admin_note')->nullable()->comment('หมายเหตุจากผู้ดูแล');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('ผู้แก้สถานะล่าสุด');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_feedback_tickets');
    }
};
