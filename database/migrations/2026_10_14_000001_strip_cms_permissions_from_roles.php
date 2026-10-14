<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Optional cleanup: remove cms_* keys from tb_roles.web_permissions after
 * Corporate CMS was extracted to tesgroup-corporate.
 */
return new class extends Migration
{
    private const CMS_KEYS = [
        'cms_access',
        'cms_news',
        'cms_faq',
        'cms_partners',
        'cms_leads',
        'cms_publish',
        'cms_settings',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('tb_roles') || ! Schema::hasColumn('tb_roles', 'web_permissions')) {
            return;
        }

        $roles = DB::table('tb_roles')->select('id', 'web_permissions')->get();

        foreach ($roles as $role) {
            $raw = $role->web_permissions;
            if ($raw === null || $raw === '') {
                continue;
            }

            $permissions = is_string($raw) ? json_decode($raw, true) : $raw;
            if (! is_array($permissions)) {
                continue;
            }

            $changed = false;
            foreach (self::CMS_KEYS as $key) {
                if (array_key_exists($key, $permissions)) {
                    unset($permissions[$key]);
                    $changed = true;
                }
            }

            if (! $changed) {
                continue;
            }

            DB::table('tb_roles')->where('id', $role->id)->update([
                'web_permissions' => json_encode($permissions, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public function down(): void
    {
        // Irreversible — cms_* permissions belong to the standalone corporate app.
    }
};
