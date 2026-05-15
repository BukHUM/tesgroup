<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * เพิ่ม web_permissions.roles ให้บทบาท Admin และบทบาทที่มี settings (ผู้ดูแลระบบเชิงตั้งค่า)
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        foreach (Role::query()->cursor() as $role) {
            $wp = $role->web_permissions ?? [];
            $hasSettings = ! empty($wp['settings']);
            $changed = false;
            if ($role->name === 'Admin' || $hasSettings) {
                $wp['roles'] = true;
                $changed = true;
            }
            if (! empty($wp['feedback_tickets'])) {
                $wp['feedback'] = true;
                $changed = true;
            }
            if ($changed) {
                $role->web_permissions = $wp;
                $role->saveQuietly();
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        foreach (Role::query()->cursor() as $role) {
            $wp = $role->web_permissions ?? [];
            if (isset($wp['roles'])) {
                unset($wp['roles']);
                $role->web_permissions = $wp;
                $role->saveQuietly();
            }
        }
    }
};
