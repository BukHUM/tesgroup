<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * แยกสิทธิ์เครื่องมือระบบจาก settings และเพิ่ม feedback_tickets_delete
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        $adminNames = config('role_hierarchy.admin_role_names', ['Admin', 'System Admin']);
        $adminLevel = (int) config('role_hierarchy.levels.Admin', 100000);

        foreach (Role::query()->cursor() as $role) {
            $wp = is_array($role->web_permissions) ? $role->web_permissions : [];
            $hadSettings = ! empty($wp['settings']);

            if ($hadSettings) {
                $wp['audit_log'] = true;
                $wp['maintenance'] = true;
                $wp['scripts'] = true;
            }

            $isAdminRole = in_array($role->name, $adminNames, true);
            $highLevel = (int) ($role->hierarchy_level ?? 0) >= $adminLevel;

            if ($isAdminRole) {
                foreach (array_keys(config('web_permissions.definitions', [])) as $key) {
                    $wp[$key] = true;
                }
            }

            if (! empty($wp['feedback_tickets']) && ($isAdminRole || $highLevel)) {
                $wp['feedback_tickets_delete'] = true;
            }

            $role->web_permissions = $wp;
            $role->saveQuietly();
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        foreach (Role::query()->cursor() as $role) {
            $wp = is_array($role->web_permissions) ? $role->web_permissions : [];
            unset($wp['audit_log'], $wp['maintenance'], $wp['scripts'], $wp['feedback_tickets_delete']);
            $role->web_permissions = $wp;
            $role->saveQuietly();
        }
    }
};
