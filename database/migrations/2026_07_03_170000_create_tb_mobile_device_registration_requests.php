<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_mobile_device_registration_requests')) {
            return;
        }

        Schema::create('tb_mobile_device_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('พนักงานที่ระบุจากรหัสพนักงาน');
            $table->string('user_code', 32)->comment('รหัสพนักงานที่กรอกจากแอป');
            $table->string('device_id', 32)->comment('รหัสเครื่องจากแอป');
            $table->string('device_platform', 16)->default('android');
            $table->string('device_note', 255)->nullable();
            $table->string('status', 16)->default('pending')->comment('pending|approved|rejected|superseded');
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'status']);
            $table->index(['device_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_mobile_device_registration_requests');
    }
};
