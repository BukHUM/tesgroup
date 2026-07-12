<?php

namespace Tests\Unit;

use App\Models\Dashboard;
use App\Models\Role;
use App\Models\User;
use App\Services\Mobile\MobileHomeLayoutResolver;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileHomeLayoutResolverTest extends TestCase
{
    private MobileHomeLayoutResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        $this->seedDashboards();
        $this->resolver = app(MobileHomeLayoutResolver::class);
    }

    public function test_default_dashboard_preset_includes_menu_tiles(): void
    {
        $dashboard = Dashboard::query()->where('code', Dashboard::CODE_DEFAULT)->firstOrFail();
        $layout = $this->resolver->layoutFromDashboard($dashboard);

        $this->assertContains('menu_tiles', $layout['widgets']);
        $this->assertContains('collection_stats', $layout['widgets']);
        $this->assertTrue($layout['menus']['collection']);
    }

    public function test_role_override_limits_menus_for_user(): void
    {
        $default = Dashboard::query()->where('code', Dashboard::CODE_DEFAULT)->firstOrFail();

        $role = Role::query()->create([
            'name' => 'Field Driver',
            'description' => 'test',
            'hierarchy_level' => 1000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode([]),
            'allow_web_login' => 0,
            'allow_mobile_login' => 1,
        ]);

        $override = [
            'widgets' => ['server_clock', 'menu_tiles'],
            'menus' => [
                'collection' => true,
                'factory' => false,
                'checkin_prepare' => true,
                'tank_change' => false,
                'first_weight' => false,
            ],
        ];

        $role->dashboards()->sync([
            $default->id => [
                'is_default' => true,
                'mobile_layout_json' => json_encode($override, JSON_UNESCAPED_UNICODE),
            ],
        ]);

        $user = User::query()->create([
            'email' => 'driver@test.local',
            'password' => 'password',
            'uname' => 'driver1',
            'full_name' => 'Driver',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        $layout = $this->resolver->resolveForUser($user->fresh(['roles']));

        $this->assertSame(Dashboard::CODE_DEFAULT, $layout['code']);
        $this->assertTrue($layout['menus']['collection']);
        $this->assertFalse($layout['menus']['factory']);
        $this->assertFalse($layout['menus']['first_weight']);
        $this->assertNotContains('executive_overview', $layout['widgets']);
        // Role pivot กำหนด widgets เอง (ไม่มี collection_stats) — ต้องเคารพ override
        $this->assertSame(['server_clock', 'menu_tiles'], $layout['widgets']);
    }

    public function test_to_api_payload_applies_global_kill_switch(): void
    {
        $layout = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT);
        $payload = MobileHomeLayoutDefinition::toApiPayload(
            Dashboard::CODE_DEFAULT,
            'Default',
            array_merge($layout, ['code' => Dashboard::CODE_DEFAULT, 'name' => 'Default']),
            [
                'menu_collection' => true,
                'menu_factory' => false,
                'menu_checkin_prepare' => true,
                'menu_tank_change' => true,
                'menu_first_weight' => true,
                'home_employee_profile' => true,
            ],
        );

        $this->assertTrue($payload['menus']['collection']);
        $this->assertFalse($payload['menus']['factory']);
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('tb_role_dashboard');
        Schema::dropIfExists('tb_dashboards');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('description')->nullable();
            $table->integer('hierarchy_level')->default(0);
            $table->integer('inactive')->default(0);
            $table->json('permissions')->nullable();
            $table->json('web_permissions')->nullable();
            $table->boolean('allow_web_login')->default(true);
            $table->boolean('allow_mobile_login')->default(true);
            $table->timestamps();
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('tb_dashboards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->json('mobile_layout_json')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->smallInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_role_dashboard', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('dashboard_id');
            $table->boolean('is_default')->default(false);
            $table->json('mobile_layout_json')->nullable();
            $table->timestamps();
        });
    }

    private function seedDashboards(): void
    {
        foreach ([
            Dashboard::CODE_DEFAULT,
        ] as $code) {
            Dashboard::query()->create([
                'code' => $code,
                'name' => $code,
                'description' => $code,
                'mobile_layout_json' => MobileHomeLayoutDefinition::presetForCode($code),
                'sort_order' => 10,
                'inactive' => 0,
            ]);
        }
    }
}
