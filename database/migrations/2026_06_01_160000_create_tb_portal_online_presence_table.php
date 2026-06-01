<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_portal_online_presence', function (Blueprint $table) {
            $table->string('session_id', 191)->primary();
            $table->string('subject_key', 191)->index();
            $table->string('auth_type', 16);
            $table->string('display_name', 191)->nullable();
            $table->string('line_user_id', 64)->nullable();
            $table->string('email', 120)->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('last_seen_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_portal_online_presence');
    }
};
