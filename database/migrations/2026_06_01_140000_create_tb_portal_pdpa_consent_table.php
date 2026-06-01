<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_portal_pdpa_consent', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 8)->comment('line | web');
            $table->string('subject_key', 128);
            $table->string('policy_version', 32);
            $table->timestamp('consented_at');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->unique(['subject_type', 'subject_key', 'policy_version'], 'uniq_portal_pdpa_subject_version');
            $table->index(['subject_type', 'subject_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_portal_pdpa_consent');
    }
};
