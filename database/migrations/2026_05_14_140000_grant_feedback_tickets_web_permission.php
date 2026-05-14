<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * เพิ่ม web_permissions.feedback_tickets ให้บทบาท Admin และบทบาทที่มี settings (ผู้ดูแลระบบเชิงตั้งค่า)
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        foreach (Role::query()->cursor() as $role) {
            $wp = $role->web_permissions ?? [];
            $settings = $wp['settings'] ?? false;
            $hasSettings = $settings === true || $settings === 1 || $settings === '1';
            if ($role->name === 'Admin' || $hasSettings) {
                $wp['feedback_tickets'] = true;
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
            if (array_key_exists('feedback_tickets', $wp)) {
                unset($wp['feedback_tickets']);
                $role->web_permissions = $wp;
                $role->saveQuietly();
            }
        }
    }
};
