<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_hospital_portal_access', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id');
            $table->string('auth_type', 16)->default('web')->comment('web = login อีเมล, line = สิทธิ์พอร์ทัลเสริมตาม line_user_id');
            $table->string('line_user_id', 64)->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->comment('อ้าง tb_user ถ้ามี');
            $table->string('email', 120)->nullable();
            $table->string('password', 255)->nullable();
            $table->string('display_name', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('granted_by')->nullable();
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->index(['hospital_id', 'is_active']);
            $table->index(['email', 'is_active']);
            $table->index(['line_user_id', 'is_active']);
            $table->unique(['hospital_id', 'email'], 'uniq_portal_hospital_email');
            $table->unique(['hospital_id', 'line_user_id'], 'uniq_portal_hospital_line');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_hospital_portal_access');
    }
};
