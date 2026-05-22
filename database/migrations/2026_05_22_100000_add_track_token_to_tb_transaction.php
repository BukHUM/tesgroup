<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->string('track_token', 64)->nullable()->unique()->after('driver_location_at')
                ->comment('ลิงก์ติดตามลูกค้า /track/{token}');
            $table->timestamp('track_expires_at')->nullable()->after('track_token')
                ->comment('หมดอายุลิงก์ติดตาม');
        });
    }

    public function down(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->dropColumn(['track_token', 'track_expires_at']);
        });
    }
};
