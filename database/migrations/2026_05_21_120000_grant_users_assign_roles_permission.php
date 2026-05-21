<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('tb_roles')) {
            return;
        }

        Role::query()->each(function (Role $role) {
            $wp = is_array($role->web_permissions) ? $role->web_permissions : [];
            if (! empty($wp['users']) && ! array_key_exists('users_assign_roles', $wp)) {
                $wp['users_assign_roles'] = true;
                $role->web_permissions = $wp;
                $role->save();
            }
        });
    }

    public function down(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('tb_roles')) {
            return;
        }

        Role::query()->each(function (Role $role) {
            $wp = is_array($role->web_permissions) ? $role->web_permissions : [];
            if (array_key_exists('users_assign_roles', $wp)) {
                unset($wp['users_assign_roles']);
                $role->web_permissions = $wp;
                $role->save();
            }
        });
    }
};
