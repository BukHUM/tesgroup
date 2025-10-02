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
        Schema::table('tb_transaction_sign', function (Blueprint $table) {
            $table->string('latitude', 25)->nullable()->comment('ละติจูด')->after('sign_image');
            $table->string('longitude', 25)->nullable()->comment('ลองจิจูด')->after('latitude');
            $table->text('chk_address')->nullable()->comment('ที่อยู่ที่ตรวจสอบ')->after('longitude');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tb_transaction_sign', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'chk_address']);
        });
    }
};