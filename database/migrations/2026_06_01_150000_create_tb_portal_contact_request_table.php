<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_portal_contact_request', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id');
            $table->string('auth_type', 8)->comment('line | web');
            $table->string('subject_key', 128)->nullable();
            $table->string('contact_name', 120);
            $table->string('contact_phone', 40)->nullable();
            $table->string('contact_email', 120)->nullable();
            $table->text('message');
            $table->string('status', 16)->default('pending');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['hospital_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_portal_contact_request');
    }
};
