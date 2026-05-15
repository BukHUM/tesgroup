<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ซิงก์สิทธิ์เว็บของ Admin ให้ครบทุกคีย์ใน config และบังคับ dashboard=true ถ้ามีสิทธิ์อื่นอย่างน้อยหนึ่งรายการ
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            return;
        }

        $keys = array_keys(config('web_permissions.definitions', []));

        foreach (Role::query()->cursor() as $role) {
            $wp = $role->web_permissions ?? [];
            $any = false;
            foreach ($wp as $v) {
                if (! empty($v)) {
                    $any = true;
                    break;
                }
            }
            if ($any) {
                $wp['dashboard'] = true;
            }
            if ($role->name === 'Admin') {
                foreach ($keys as $k) {
                    $wp[$k] = true;
                }
            }
            $role->web_permissions = $wp;
            $role->saveQuietly();
        }
    }

    public function down(): void
    {
        // ไม่ rollback คีย์อัตโนมัติ — ใช้หน้าจัดการ Role แก้เองได้
    }
};
