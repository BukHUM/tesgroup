<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_user_factory')) {
            return;
        }

        Schema::create('tb_user_factory', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('factory_id');
            $table->timestamps();

            $table->unique(['user_id', 'factory_id']);
            $table->index('factory_id');

            $table->foreign('user_id')
                ->references('id')
                ->on('tb_user')
                ->cascadeOnDelete();
            $table->foreign('factory_id')
                ->references('id')
                ->on('tb_factory')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_user_factory');
    }
};
