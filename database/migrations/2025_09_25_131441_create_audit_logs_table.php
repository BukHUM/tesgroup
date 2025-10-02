<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->nullable()->comment('รหัสผู้ใช้');
            $table->string('action', 100)->comment('การกระทำ');
            $table->string('model_type', 100)->nullable()->comment('ประเภทโมเดล');
            $table->bigInteger('model_id')->nullable()->comment('รหัสโมเดล');
            $table->json('old_values')->nullable()->comment('ข้อมูลเดิม');
            $table->json('new_values')->nullable()->comment('ข้อมูลใหม่');
            $table->string('ip_address', 45)->nullable()->comment('IP Address');
            $table->string('user_agent', 500)->nullable()->comment('User Agent');
            $table->text('description')->nullable()->comment('คำอธิบาย');
            $table->timestamps();
            
            // Indexes
            $table->index('user_id');
            $table->index('action');
            $table->index('model_type');
            $table->index('model_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};