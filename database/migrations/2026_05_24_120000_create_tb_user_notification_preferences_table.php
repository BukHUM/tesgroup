<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_user_notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('ผู้ใช้');
            $table->string('channel', 16)->comment('web|email');
            $table->string('event_key', 64)->default('*')->comment('* = ทั้งช่องทาง, หรือรหัสเหตุการณ์');
            $table->boolean('enabled')->default(true)->comment('false = ปิดรับ (opt-out)');
            $table->timestamps();

            $table->unique(['user_id', 'channel', 'event_key'], 'uq_user_notification_pref');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_user_notification_preferences');
    }
};
