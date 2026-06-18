<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital') || Schema::hasColumn('tb_hospital', 'default_factory_id')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            $table->unsignedBigInteger('default_factory_id')->nullable()->after('parent_zone_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital') || ! Schema::hasColumn('tb_hospital', 'default_factory_id')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            $table->dropColumn('default_factory_id');
        });
    }
};
