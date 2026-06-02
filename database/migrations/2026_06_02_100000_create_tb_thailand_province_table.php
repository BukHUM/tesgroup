<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_thailand_province', function (Blueprint $table) {
            $table->id();
            $table->string('name_th', 100)->unique()->comment('ชื่อจังหวัดมาตรฐาน');
            $table->string('region_code', 20)->comment('รหัสภูมิภาค BANGKOK|CENTRAL|...');
            $table->json('aliases')->nullable()->comment('ชื่อย่อ/สะกดอื่น → name_th');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('inactive')->default(false);
            $table->timestamps();

            $table->index(['region_code', 'inactive']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_thailand_province');
    }
};
