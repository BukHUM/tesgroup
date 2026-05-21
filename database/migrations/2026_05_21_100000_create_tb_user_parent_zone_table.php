<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_user_parent_zone')) {
            return;
        }

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();

            $table->unique(['user_id', 'parent_zone_id']);
            $table->index('parent_zone_id');

            $table->foreign('user_id')
                ->references('id')
                ->on('tb_user')
                ->cascadeOnDelete();

            $table->foreign('parent_zone_id')
                ->references('id')
                ->on('tb_parent_zone')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_user_parent_zone');
    }
};
