<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_dashboards') && ! Schema::hasColumn('tb_dashboards', 'mobile_layout_json')) {
            Schema::table('tb_dashboards', function (Blueprint $table) {
                $table->json('mobile_layout_json')->nullable()->after('description')
                    ->comment('Preset widgets + menus for mobile home (WTMS)');
            });
        }

        if (Schema::hasTable('tb_role_dashboard') && ! Schema::hasColumn('tb_role_dashboard', 'mobile_layout_json')) {
            Schema::table('tb_role_dashboard', function (Blueprint $table) {
                $table->json('mobile_layout_json')->nullable()->after('is_default')
                    ->comment('Role override for mobile home on this dashboard');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_dashboards') && Schema::hasColumn('tb_dashboards', 'mobile_layout_json')) {
            Schema::table('tb_dashboards', function (Blueprint $table) {
                $table->dropColumn('mobile_layout_json');
            });
        }

        if (Schema::hasTable('tb_role_dashboard') && Schema::hasColumn('tb_role_dashboard', 'mobile_layout_json')) {
            Schema::table('tb_role_dashboard', function (Blueprint $table) {
                $table->dropColumn('mobile_layout_json');
            });
        }
    }
};
