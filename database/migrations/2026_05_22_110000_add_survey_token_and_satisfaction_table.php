<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->string('survey_token', 64)->nullable()->unique()->after('track_expires_at');
            $table->timestamp('survey_expires_at')->nullable()->after('survey_token');
        });

        Schema::create('tb_collection_satisfaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedTinyInteger('score')->comment('1-5');
            $table->text('comment')->nullable();
            $table->string('line_user_id', 64)->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();

            $table->unique('transaction_id');
            $table->index('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_collection_satisfaction');

        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->dropColumn(['survey_token', 'survey_expires_at']);
        });
    }
};
