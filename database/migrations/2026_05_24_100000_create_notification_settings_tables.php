<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_notification_channel_config', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 32)->comment('email|line');
            $table->string('config_key', 64)->comment('เช่น smtp_host, channel_access_token');
            $table->text('config_value')->nullable()->comment('encrypt ถ้า is_secret=1');
            $table->boolean('is_secret')->default(false);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['channel', 'config_key'], 'uq_notification_channel_config');
        });

        Schema::create('tb_notification_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 64)->comment('เช่น transaction_created');
            $table->string('channel', 32)->comment('web|email');
            $table->boolean('enabled')->default(true);
            $table->string('recipient_mode', 32)->default('none')
                ->comment('none|roles|users|permission|external_emails|feedback_managers|reporter');
            $table->json('recipient_payload')->nullable();
            $table->timestamps();

            $table->unique(['event_key', 'channel'], 'uq_notification_rules');
        });

        Schema::create('tb_notification_delivery_log', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 32);
            $table->string('event_key', 64)->nullable();
            $table->string('recipient', 255)->comment('email หรือ line_user_id');
            $table->string('subject', 255)->nullable();
            $table->string('status', 16)->comment('sent|failed|skipped');
            $table->text('error_message')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['channel', 'created_at'], 'idx_notification_delivery_channel_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_notification_delivery_log');
        Schema::dropIfExists('tb_notification_rules');
        Schema::dropIfExists('tb_notification_channel_config');
    }
};
