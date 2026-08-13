<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_user_mobile_device_last')) {
            return;
        }

        Schema::create('tb_user_mobile_device_last', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('device_id', 32)->nullable()->comment('IMEI / รหัสเครื่องจากแอปล่าสุด');
            $table->string('brand', 48)->nullable();
            $table->string('model', 96)->nullable();
            $table->string('platform', 16)->nullable();
            $table->string('os_version', 32)->nullable();
            $table->unsignedSmallInteger('os_sdk')->nullable();
            $table->string('app_version', 64)->nullable();
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_user_mobile_device_last');
    }
};
