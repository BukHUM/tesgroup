<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_collection_satisfaction_media')) {
            return;
        }

        Schema::create('tb_collection_satisfaction_media', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('collection_satisfaction_id');
            $table->string('media_type', 16)->comment('image|video');
            $table->string('storage_path', 512);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 64);
            $table->unsignedInteger('file_size')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('collection_satisfaction_id', 'tb_csat_media_satisfaction_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_collection_satisfaction_media');
    }
};
