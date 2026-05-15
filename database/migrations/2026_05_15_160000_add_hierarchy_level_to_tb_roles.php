<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        if (! Schema::hasColumn('tb_roles', 'hierarchy_level')) {
            Schema::table('tb_roles', function (Blueprint $table) {
                $table->unsignedInteger('hierarchy_level')->default(0);
            });
        }

        $levels = config('role_hierarchy.levels', []);
        $unknown = (int) config('role_hierarchy.unknown_role_level', 10000);

        foreach (DB::table('tb_roles')->select('id', 'name')->cursor() as $row) {
            $name = (string) $row->name;
            $level = isset($levels[$name]) ? (int) $levels[$name] : $unknown;
            DB::table('tb_roles')->where('id', $row->id)->update(['hierarchy_level' => $level]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_roles') && Schema::hasColumn('tb_roles', 'hierarchy_level')) {
            Schema::table('tb_roles', function (Blueprint $table) {
                $table->dropColumn('hierarchy_level');
            });
        }
    }
};
