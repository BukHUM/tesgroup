<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageCorporateSiteSettings;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class CorporateCmsSiteSettingsPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'corporate.cms_path' => 'cms',
            'corporate.public_prefix' => 'corporate',
            'corporate.public_domain' => null,
            'cache.default' => 'array',
        ]);

        $this->ensureSchema();
    }

    public function test_settings_page_renders_tabs(): void
    {
        $user = User::query()->create([
            'uname' => 'CMSSET',
            'email' => 'cms-settings@example.com',
            'password' => 'secret',
            'inactive' => 0,
            'full_name' => 'CMS Settings',
        ]);

        // Grant cms_settings via web_permissions JSON on a role-less admin path:
        // User::hasWebPermission may check roles — use actingAs + mock if needed.
        $this->actingAs($user);

        // Bypass permission by temporarily binding canAccess via force: call Livewire with
        // a user that has web permission through roles table if present.
        if (Schema::hasTable('tb_roles') && Schema::hasTable('tb_user_roles')) {
            $roleId = Schema::getConnection()->table('tb_roles')->insertGetId([
                'name' => 'CMS Settings Role',
                'description' => 'test',
                'hierarchy_level' => 1000,
                'inactive' => 0,
                'permissions' => json_encode([]),
                'web_permissions' => json_encode(['cms_settings' => true, 'cms_access' => true]),
                'allow_web_login' => 1,
                'allow_mobile_login' => 0,
            ]);
            Schema::getConnection()->table('tb_user_roles')->insert([
                'user_id' => $user->id,
                'role_id' => $roleId,
            ]);
        }

        $user = $user->fresh(['roles']);

        Livewire::actingAs($user)
            ->test(ManageCorporateSiteSettings::class)
            ->assertOk()
            ->assertSee('ตั้งค่าเว็บไซต์บริษัท', false)
            ->assertSee('แบรนด์', false)
            ->assertSee('เมนู', false)
            ->assertSee('หน้าแรก', false)
            ->assertSee('ติดต่อและสถิติ', false)
            ->assertSee('บันทึก', false)
            ->assertDontSee('ดูหน้าบ้าน', false);
    }

    public function test_page_title_renders_in_topbar(): void
    {
        $user = User::query()->create([
            'uname' => 'CMSTITLE',
            'email' => 'cms-title@example.com',
            'password' => 'secret',
            'inactive' => 0,
            'full_name' => 'CMS Title',
        ]);

        $this->actingAs($user);

        if (Schema::hasTable('tb_roles') && Schema::hasTable('tb_user_roles')) {
            $roleId = Schema::getConnection()->table('tb_roles')->insertGetId([
                'name' => 'CMS Title Role',
                'description' => 'test',
                'hierarchy_level' => 1000,
                'inactive' => 0,
                'permissions' => json_encode([]),
                'web_permissions' => json_encode(['cms_settings' => true, 'cms_access' => true]),
                'allow_web_login' => 1,
                'allow_mobile_login' => 0,
            ]);
            Schema::getConnection()->table('tb_user_roles')->insert([
                'user_id' => $user->id,
                'role_id' => $roleId,
            ]);
        }

        $user = $user->fresh(['roles']);

        $html = $this->actingAs($user)
            ->get(ManageCorporateSiteSettings::getUrl())
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(
            'data-cms-topbar-title="1"',
            $html,
            'Topbar title marker missing from rendered HTML.',
        );
        $this->assertMatchesRegularExpression(
            '/data-cms-topbar-title="1"[^>]*>\s*<h1[^>]*>\s*ตั้งค่าเว็บไซต์บริษัท\s*<\/h1>/u',
            $html,
        );
    }

    private function ensureSchema(): void
    {
        if (! Schema::hasTable('tb_user')) {
            Schema::create('tb_user', function (Blueprint $table) {
                $table->increments('id');
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->string('uname')->nullable();
                $table->string('full_name')->nullable();
                $table->tinyInteger('inactive')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_roles')) {
            Schema::create('tb_roles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('description')->nullable();
                $table->integer('hierarchy_level')->default(0);
                $table->tinyInteger('inactive')->default(0);
                $table->text('permissions')->nullable();
                $table->text('web_permissions')->nullable();
                $table->tinyInteger('allow_web_login')->default(1);
                $table->tinyInteger('allow_mobile_login')->default(0);
            });
        }

        if (! Schema::hasTable('tb_user_roles')) {
            Schema::create('tb_user_roles', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('role_id');
            });
        }

        if (! Schema::hasTable('corporate_site_settings')) {
            Schema::create('corporate_site_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->timestamps();
            });
        }
    }
}
