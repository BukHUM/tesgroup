<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * เพิ่มสิทธิ์ mobile_settings ให้ Admin และบทบาทที่เคยเข้าตั้งค่ามือถือได้ (maintenance/settings)
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        $adminNames = config('role_hierarchy.admin_role_names', ['Admin', 'System Admin']);

        foreach (Role::query()->cursor() as $role) {
            $wp = is_array($role->web_permissions) ? $role->web_permissions : [];
            $isAdminRole = in_array($role->name, $adminNames, true);

            if ($isAdminRole) {
                foreach (array_keys(config('web_permissions.definitions', [])) as $key) {
                    $wp[$key] = true;
                }
            } elseif (! empty($wp['maintenance']) || ! empty($wp['settings'])) {
                $wp['mobile_settings'] = true;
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
            unset($wp['mobile_settings']);
            $role->web_permissions = $wp;
            $role->saveQuietly();
        }
    }
};
