<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_checkin') || Schema::hasColumn('tb_checkin', 'factory_id')) {
            return;
        }

        Schema::table('tb_checkin', function (Blueprint $table) {
            $table->unsignedBigInteger('factory_id')->nullable()->after('user_id')->comment('โรงกำจัดที่เช็คอินเริ่มงาน');
            $table->index('factory_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_checkin') || ! Schema::hasColumn('tb_checkin', 'factory_id')) {
            return;
        }

        Schema::table('tb_checkin', function (Blueprint $table) {
            $table->dropIndex(['factory_id']);
            $table->dropColumn('factory_id');
        });
    }
};
