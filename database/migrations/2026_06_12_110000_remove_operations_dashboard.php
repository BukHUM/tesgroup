<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->hasTables()) {
            return;
        }

        $operationsId = DB::table('tb_dashboards')->where('code', 'operations')->value('id');
        $defaultId = DB::table('tb_dashboards')->where('code', 'default')->value('id');

        if (! $operationsId || ! $defaultId) {
            return;
        }

        $roleIdsNeedingDefault = DB::table('tb_role_dashboard')
            ->where('dashboard_id', $operationsId)
            ->where('is_default', true)
            ->pluck('role_id');

        DB::table('tb_role_dashboard')->where('dashboard_id', $operationsId)->delete();

        $now = now();
        foreach ($roleIdsNeedingDefault as $roleId) {
            $existing = DB::table('tb_role_dashboard')
                ->where('role_id', $roleId)
                ->where('dashboard_id', $defaultId)
                ->first();

            if ($existing) {
                DB::table('tb_role_dashboard')
                    ->where('id', $existing->id)
                    ->update(['is_default' => true, 'updated_at' => $now]);
            } else {
                DB::table('tb_role_dashboard')->insert([
                    'role_id' => $roleId,
                    'dashboard_id' => $defaultId,
                    'is_default' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('tb_dashboards')
            ->where('id', $operationsId)
            ->update(['inactive' => 1, 'updated_at' => $now]);
    }

    public function down(): void
    {
        if (! $this->hasTables()) {
            return;
        }

        DB::table('tb_dashboards')
            ->where('code', 'operations')
            ->update(['inactive' => 0, 'updated_at' => now()]);
    }

    private function hasTables(): bool
    {
        return DB::getSchemaBuilder()->hasTable('tb_dashboards')
            && DB::getSchemaBuilder()->hasTable('tb_role_dashboard');
    }
};
