<?php

namespace Tests\Unit;

use App\Models\Dashboard;
use App\Models\Role;
use App\Models\User;
use App\Services\Mobile\MobileHomeCollectionStatsService;
use App\Services\Mobile\MobileMenuGate;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileMenuGateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        $this->seedDashboards();
    }

    public function test_denies_collection_api_menu_when_role_disables_it(): void
    {
        $default = Dashboard::query()->where('code', Dashboard::CODE_DEFAULT)->firstOrFail();

        $role = Role::query()->create([
            'name' => 'Limited Driver',
            'description' => 'test',
            'hierarchy_level' => 1000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode([]),
            'allow_web_login' => 0,
            'allow_mobile_login' => 1,
        ]);

        $layout = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT);
        $layout['menus']['collection'] = false;
        $layout['menus']['checkin_prepare'] = true;

        $role->dashboards()->sync([
            $default->id => [
                'is_default' => true,
                'mobile_layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE),
            ],
        ]);

        $user = User::query()->create([
            'email' => 'limited@test.local',
            'password' => 'password',
            'uname' => 'limited1',
            'full_name' => 'Limited',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        $gate = app(MobileMenuGate::class);

        $this->assertFalse($gate->allows($user->fresh(['roles']), 'collection'));
        $this->assertTrue($gate->allows($user, 'checkin_prepare'));
    }

    public function test_denies_collection_stats_widget_when_not_in_layout(): void
    {
        $default = Dashboard::query()->where('code', Dashboard::CODE_DEFAULT)->firstOrFail();

        $role = Role::query()->create([
            'name' => 'No Stats',
            'description' => 'test',
            'hierarchy_level' => 1000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode([]),
            'allow_web_login' => 0,
            'allow_mobile_login' => 1,
        ]);

        $layout = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT);
        $layout['widgets'] = array_values(array_filter(
            $layout['widgets'],
            fn (string $w) => $w !== 'collection_stats'
        ));

        $role->dashboards()->sync([
            $default->id => [
                'is_default' => true,
                'mobile_layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE),
            ],
        ]);

        $user = User::query()->create([
            'email' => 'nostats@test.local',
            'password' => 'password',
            'uname' => 'nostats1',
            'full_name' => 'No Stats',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        $this->assertFalse(app(MobileMenuGate::class)->allowsWidget($user->fresh(['roles']), 'collection_stats'));
    }

    public function test_executive_layout_uses_employee_stats_scope_like_collection_list(): void
    {
        $executive = Dashboard::query()->where('code', Dashboard::CODE_EXECUTIVE)->firstOrFail();

        $role = Role::query()->create([
            'name' => 'Mobile Manager',
            'description' => 'test',
            'hierarchy_level' => 500,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode([]),
            'allow_web_login' => 1,
            'allow_mobile_login' => 1,
        ]);

        $role->dashboards()->sync([
            $executive->id => ['is_default' => true],
        ]);

        $user = User::query()->create([
            'email' => 'manager@test.local',
            'password' => 'password',
            'uname' => 'manager1',
            'full_name' => 'Manager',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        $fresh = $user->fresh(['roles']);
        $scope = app(MobileHomeCollectionStatsService::class)->resolveStatsScope($fresh);

        $this->assertSame(MobileHomeCollectionStatsService::SCOPE_EMPLOYEE, $scope);
    }

    public function test_executive_layout_allows_executive_overview_widget(): void
    {
        $executive = Dashboard::query()->where('code', Dashboard::CODE_EXECUTIVE)->firstOrFail();

        $role = Role::query()->create([
            'name' => 'Exec Mobile',
            'description' => 'test',
            'hierarchy_level' => 500,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode([]),
            'allow_web_login' => 1,
            'allow_mobile_login' => 1,
        ]);

        $role->dashboards()->sync([
            $executive->id => ['is_default' => true],
        ]);

        $user = User::query()->create([
            'email' => 'exec@test.local',
            'password' => 'password',
            'uname' => 'exec1',
            'full_name' => 'Executive',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        $gate = app(MobileMenuGate::class);
        $fresh = $user->fresh(['roles']);

        $this->assertTrue($gate->allowsWidget($fresh, 'executive_overview'));
        $this->assertFalse($gate->allowsWidget($fresh, 'collection_stats'));
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('tb_role_dashboard');
        Schema::dropIfExists('tb_dashboards');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_user_department');
        Schema::dropIfExists('tb_department');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_department', function (Blueprint $table) {
            $table->string('dep_id', 10)->primary();
            $table->string('dep_name')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user_department', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('dep_id', 10);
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

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    private function seedDashboards(): void
    {
        foreach ([Dashboard::CODE_DEFAULT, Dashboard::CODE_EXECUTIVE] as $code) {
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
