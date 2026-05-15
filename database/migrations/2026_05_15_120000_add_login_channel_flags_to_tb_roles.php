<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        Schema::table('tb_roles', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_roles', 'allow_web_login')) {
                $table->boolean('allow_web_login')->default(true)->after('web_permissions');
            }
            if (! Schema::hasColumn('tb_roles', 'allow_mobile_login')) {
                $table->boolean('allow_mobile_login')->default(true)->after('allow_web_login');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        Schema::table('tb_roles', function (Blueprint $table) {
            if (Schema::hasColumn('tb_roles', 'allow_mobile_login')) {
                $table->dropColumn('allow_mobile_login');
            }
            if (Schema::hasColumn('tb_roles', 'allow_web_login')) {
                $table->dropColumn('allow_web_login');
            }
        });
    }
};
