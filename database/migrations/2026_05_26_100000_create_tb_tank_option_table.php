<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_tank_option', function (Blueprint $table) {
            $table->id();
            $table->string('option_type', 20)->comment('material | color');
            $table->string('name', 100)->comment('ชื่อวัสดุหรือสี');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();

            $table->unique(['option_type', 'name']);
            $table->index(['option_type', 'inactive']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_tank_option');
    }
};
