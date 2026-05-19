<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique()->comment('รหัสการตั้งค่า');
            $table->text('value')->nullable()->comment('ค่าการตั้งค่า');
            $table->timestamps();
        });

        DB::table('tb_app_settings')->insert([
            'key' => 'audit_log_retention_days',
            'value' => (string) config('audit.retention_days_default', 7),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_app_settings');
    }
};
