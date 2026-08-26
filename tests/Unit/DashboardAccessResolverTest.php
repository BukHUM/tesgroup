<?php

namespace Tests\Unit;

use App\Models\Dashboard;
use App\Models\Role;
use App\Models\User;
use App\Services\Dashboard\DashboardAccessResolver;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class DashboardAccessResolverTest extends TestCase
{
    private DashboardAccessResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureMinimalSchema();
        $this->resolver = app(DashboardAccessResolver::class);
        $this->seedDashboards();
    }

    public function test_role_assigned_dashboard_is_allowed(): void
    {
        $role = Role::query()->create([
            'name' => 'Test Ops',
            'description' => 'test',
            'hierarchy_level' => 1000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode(['dashboard' => true]),
            'allow_web_login' => 1,
            'allow_mobile_login' => 0,
        ]);

        $default = Dashboard::query()->where('code', Dashboard::CODE_DEFAULT)->firstOrFail();
        $role->dashboards()->sync([$default->id => ['is_default' => true]]);

        $user = User::query()->create([
            'email' => 'ops@test.local',
            'password' => 'password',
            'uname' => 'opsuser',
            'full_name' => 'Ops User',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        $allowed = $this->resolver->allowedFor($user->fresh(['roles']));

        $this->assertCount(1, $allowed);
        $this->assertSame(Dashboard::CODE_DEFAULT, $allowed->first()->code);
    }

    public function test_admin_can_access_all_dashboard_codes(): void
    {
        $adminRole = Role::query()->create([
            'name' => 'Admin',
            'description' => 'test',
            'hierarchy_level' => 100000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode(['dashboard' => true]),
            'allow_web_login' => 1,
            'allow_mobile_login' => 1,
        ]);

        $user = User::query()->create([
            'email' => 'admin@test.local',
            'password' => 'password',
            'uname' => 'adminuser',
            'full_name' => 'Admin User',
            'inactive' => 0,
        ]);
        $user->roles()->attach($adminRole->id);
        $fresh = $user->fresh(['roles']);

        $this->assertTrue($this->resolver->canAccess($fresh, Dashboard::CODE_EXECUTIVE));
        $this->assertTrue($this->resolver->canAccess($fresh, Dashboard::CODE_DEFAULT));
        $this->assertGreaterThanOrEqual(3, $this->resolver->allowedFor($fresh)->count());
    }

    public function test_resolve_active_with_preview_does_not_requery_when_code_is_already_allowed(): void
    {
        $adminRole = Role::query()->create([
            'name' => 'Admin',
            'description' => 'test',
            'hierarchy_level' => 100000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode(['dashboard' => true]),
            'allow_web_login' => 1,
            'allow_mobile_login' => 1,
        ]);

        $user = User::query()->create([
            'email' => 'admin-preview@test.local',
            'password' => 'password',
            'uname' => 'adminpreview',
            'full_name' => 'Admin Preview',
            'inactive' => 0,
        ]);
        $user->roles()->attach($adminRole->id);
        $fresh = $user->fresh(['roles']);
        $allowed = $this->resolver->allowedFor($fresh);

        $dashboardQueries = 0;
        \Illuminate\Support\Facades\DB::listen(function ($query) use (&$dashboardQueries): void {
            $sql = strtolower(preg_replace('/\s+/', ' ', $query->sql) ?? '');
            if (preg_match('/from [`"]?tb_dashboards[`"]?/i', $sql) === 1) {
                $dashboardQueries++;
            }
        });

        $request = \Illuminate\Http\Request::create('/dashboard', 'GET', ['dashboard' => Dashboard::CODE_DEFAULT]);
        $active = $this->resolver->resolveActive($fresh, $request, $allowed);

        $this->assertSame(Dashboard::CODE_DEFAULT, $active?->code);
        $this->assertSame(0, $dashboardQueries);
    }

    public function test_super_admin_role_name_is_treated_as_admin(): void
    {
        $superRole = Role::query()->create([
            'name' => 'Super Admin',
            'description' => 'test',
            'hierarchy_level' => 100000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode(['dashboard' => true]),
            'allow_web_login' => 1,
            'allow_mobile_login' => 1,
        ]);

        $user = User::query()->create([
            'email' => 'super@test.local',
            'password' => 'password',
            'uname' => 'superuser',
            'full_name' => 'Super Admin User',
            'inactive' => 0,
        ]);
        $user->roles()->attach($superRole->id);
        $fresh = $user->fresh(['roles']);

        $this->assertTrue($fresh->isAdmin());
        $this->assertTrue($this->resolver->canAccess($fresh, Dashboard::CODE_EXECUTIVE));
    }

    private function ensureMinimalSchema(): void
    {
        if (! Schema::hasTable('tb_roles')) {
            Schema::create('tb_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('description')->nullable();
                $table->integer('hierarchy_level')->default(1000);
                $table->smallInteger('inactive')->default(0);
                $table->text('permissions')->nullable();
                $table->text('web_permissions')->nullable();
                $table->boolean('allow_web_login')->default(true);
                $table->boolean('allow_mobile_login')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_user')) {
            Schema::create('tb_user', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->string('password');
                $table->string('uname')->nullable();
                $table->string('full_name')->nullable();
                $table->smallInteger('inactive')->default(0);
                $table->rememberToken()->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_user_roles')) {
            Schema::create('tb_user_roles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_dashboards')) {
            Schema::create('tb_dashboards', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 100);
                $table->string('description', 255)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->smallInteger('inactive')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_role_dashboard')) {
            Schema::create('tb_role_dashboard', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('role_id');
                $table->unsignedBigInteger('dashboard_id');
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        }
    }

    private function seedDashboards(): void
    {
        foreach ([
            ['executive', 'แดชบอร์ดผู้บริหาร', 10],
            ['admin', 'แดชบอร์ดระบบ', 30],
            ['default', 'แดชบอร์ดทั่วไป', 40],
        ] as [$code, $name, $sort]) {
            Dashboard::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'sort_order' => $sort, 'inactive' => 0]
            );
        }
    }
}
