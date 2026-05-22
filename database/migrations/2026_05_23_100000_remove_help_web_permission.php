<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ลบสิทธิ์เมนูช่วยเหลือออกจากบทบาททั้งหมด (โมดูล help ถูกถอดออกจากระบบ)
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        foreach (Role::query()->cursor() as $role) {
            $wp = $role->web_permissions ?? [];
            if (! array_key_exists('help', $wp)) {
                continue;
            }
            unset($wp['help']);
            $role->web_permissions = $wp;
            $role->saveQuietly();
        }
    }

    public function down(): void
    {
        // ไม่คืนสิทธิ์ help อัตโนมัติ
    }
};
