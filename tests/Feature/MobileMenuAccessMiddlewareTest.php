<?php

namespace Tests\Feature;

use App\Models\Dashboard;
use App\Models\Role;
use App\Models\User;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileMenuAccessMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        $this->seedDashboards();
    }

    public function test_hos_list_returns_403_when_collection_menu_disabled_for_role(): void
    {
        $user = $this->userWithoutCollectionMenu();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/mobiletransaction/hos', [
            'page' => 1,
            'per_page' => 10,
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('fnsuccess', 'false')
            ->assertJsonPath('menu_key', 'collection');
    }

    public function test_firstweight_returns_403_when_menu_disabled(): void
    {
        $user = $this->userWithoutCollectionMenu();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/firstweight/hostpitals/get', []);

        $response->assertStatus(403)
            ->assertJsonPath('menu_key', 'first_weight');
    }

    private function userWithoutCollectionMenu(): User
    {
        $default = Dashboard::query()->where('code', Dashboard::CODE_DEFAULT)->firstOrFail();

        $role = Role::query()->create([
            'name' => 'Checkin Only',
            'description' => 'test',
            'hierarchy_level' => 1000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode([]),
            'allow_web_login' => 0,
            'allow_mobile_login' => 1,
        ]);

        $layout = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT);
        foreach (MobileHomeLayoutDefinition::MENU_KEYS as $key) {
            $layout['menus'][$key] = $key === 'checkin_prepare';
        }

        $role->dashboards()->sync([
            $default->id => [
                'is_default' => true,
                'mobile_layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE),
            ],
        ]);

        $user = User::query()->create([
            'email' => 'checkinonly@test.local',
            'password' => 'password',
            'uname' => 'checkinonly',
            'full_name' => 'Checkin Only',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        return $user->fresh(['roles']);
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('tb_role_dashboard');
        Schema::dropIfExists('tb_dashboards');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('personal_access_tokens');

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

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    private function seedDashboards(): void
    {
        Dashboard::query()->create([
            'code' => Dashboard::CODE_DEFAULT,
            'name' => 'Default',
            'description' => 'Default',
            'mobile_layout_json' => MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT),
            'sort_order' => 10,
            'inactive' => 0,
        ]);
    }
}
