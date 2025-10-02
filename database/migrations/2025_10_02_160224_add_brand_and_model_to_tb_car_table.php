<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tb_car', function (Blueprint $table) {
            $table->string('brand')->nullable()->after('car_no')->comment('ยี่ห้อรถ');
            $table->string('model')->nullable()->after('brand')->comment('รุ่นรถ');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tb_car', function (Blueprint $table) {
            $table->dropColumn(['brand', 'model']);
        });
    }
};
