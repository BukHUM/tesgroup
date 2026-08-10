<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Roles for Corporate CMS (Filament). Safe to re-run — updateOrCreate by name.
 */
class CorporateCmsRoleSeeder extends Seeder
{
    public function run(): void
    {
        if (! class_exists(Role::class)) {
            return;
        }

        $editorPerms = [
            'cms_access' => true,
            'cms_news' => true,
            'cms_faq' => true,
            'cms_partners' => true,
            'cms_leads' => true,
            'cms_publish' => true,
            'cms_settings' => false,
        ];

        $adminPerms = array_merge($editorPerms, [
            'cms_settings' => true,
        ]);

        Role::query()->updateOrCreate(
            ['name' => 'Corporate Content Editor'],
            [
                'hierarchy_level' => 1500,
                'allow_web_login' => true,
                'allow_mobile_login' => false,
                'web_permissions' => $editorPerms,
                'inactive' => 0,
            ]
        );

        Role::query()->updateOrCreate(
            ['name' => 'Corporate Admin'],
            [
                'hierarchy_level' => 2000,
                'allow_web_login' => true,
                'allow_mobile_login' => false,
                'web_permissions' => $adminPerms,
                'inactive' => 0,
            ]
        );
    }
}
