<?php

namespace Tests\Unit;

use App\Models\ParentZone;
use App\Models\Role;
use App\Models\User;
use App\Services\Dashboard\DashboardDefaultService;
use App\Services\Factory\FactoryTruckOperationsService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Mockery;
use Tests\TestCase;

class DashboardDefaultServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_staff_all_routes_uses_assigned_route_ids(): void
    {
        $this->ensureRouteSchema();

        $region = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'ภาคเหนือ',
            'parent_zone_code' => 'N',
            'inactive' => 0,
        ]);
        $routeA = ParentZone::query()->create([
            'parent_id' => $region->id,
            'parent_zone_name' => 'สาย 01',
            'parent_zone_code' => '01',
            'inactive' => 0,
        ]);
        $routeB = ParentZone::query()->create([
            'parent_id' => $region->id,
            'parent_zone_name' => 'สาย 02',
            'parent_zone_code' => '02',
            'inactive' => 0,
        ]);

        $user = User::query()->create([
            'email' => 'staff@test.local',
            'password' => 'secret',
            'uname' => 'staff01',
            'full_name' => 'Staff One',
            'inactive' => 0,
        ]);
        $user->workRoutes()->sync([(int) $routeA->id, (int) $routeB->id]);

        $trucks = Mockery::mock(FactoryTruckOperationsService::class);
        $trucks->shouldReceive('countActiveTrucks')
            ->once()
            ->with(Mockery::type('string'), [(int) $routeA->id, (int) $routeB->id])
            ->andReturn(2);

        $service = new DashboardDefaultService($trucks);
        $result = $service->build($user->fresh(['workRoutes']), null);

        $this->assertSame(2, $result['vehicles_in_operation']);
        $this->assertNull($result['selected_route_id']);
        $this->assertSame([(int) $routeA->id, (int) $routeB->id], $result['filter_route_ids']);
        $this->assertCount(2, $result['route_options']);
    }

    public function test_staff_selected_route_filters_to_single_id(): void
    {
        $this->ensureRouteSchema();

        $region = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'ภาคกลาง',
            'parent_zone_code' => 'C',
            'inactive' => 0,
        ]);
        $route = ParentZone::query()->create([
            'parent_id' => $region->id,
            'parent_zone_name' => 'สาย 03',
            'parent_zone_code' => '03',
            'inactive' => 0,
        ]);

        $user = User::query()->create([
            'email' => 'staff2@test.local',
            'password' => 'secret',
            'uname' => 'staff02',
            'full_name' => 'Staff Two',
            'inactive' => 0,
        ]);
        $user->workRoutes()->sync([(int) $route->id]);

        $trucks = Mockery::mock(FactoryTruckOperationsService::class);
        $trucks->shouldReceive('countActiveTrucks')
            ->once()
            ->with(Mockery::type('string'), [(int) $route->id])
            ->andReturn(1);

        $service = new DashboardDefaultService($trucks);
        $result = $service->build($user->fresh(['workRoutes']), (int) $route->id);

        $this->assertSame(1, $result['vehicles_in_operation']);
        $this->assertSame((int) $route->id, $result['selected_route_id']);
        $this->assertSame([(int) $route->id], $result['filter_route_ids']);
    }

    public function test_admin_all_routes_passes_null_filter(): void
    {
        $this->ensureRouteSchema();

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
            'password' => 'secret',
            'uname' => 'admin01',
            'full_name' => 'Admin One',
            'inactive' => 0,
        ]);
        $user->roles()->attach($adminRole->id);

        $trucks = Mockery::mock(FactoryTruckOperationsService::class);
        $trucks->shouldReceive('countActiveTrucks')
            ->once()
            ->with(Mockery::type('string'), null)
            ->andReturn(5);

        $service = new DashboardDefaultService($trucks);
        $result = $service->build($user->fresh(['roles']), '');

        $this->assertSame(5, $result['vehicles_in_operation']);
        $this->assertNull($result['selected_route_id']);
        $this->assertNull($result['filter_route_ids']);
        $this->assertTrue($result['show_route_filter']);
    }

    public function test_count_active_trucks_matches_list_length(): void
    {
        $service = app(FactoryTruckOperationsService::class);
        $date = now()->format('Y-m-d');

        $this->assertSame(
            count($service->listActiveTrucks($date, null)),
            $service->countActiveTrucks($date, null),
        );
    }

    private function ensureRouteSchema(): void
    {
        if (! Schema::hasTable('tb_parent_zone')) {
            Schema::create('tb_parent_zone', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('parent_id')->nullable();
                $table->string('parent_zone_name')->nullable();
                $table->string('parent_zone_code')->nullable();
                $table->tinyInteger('inactive')->default(0);
                $table->tinyInteger('applies_all_regions')->default(0);
            });
        }

        if (! Schema::hasTable('tb_user')) {
            Schema::create('tb_user', function (Blueprint $table) {
                $table->increments('id');
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->string('uname')->nullable();
                $table->string('full_name')->nullable();
                $table->string('user_level', 5)->nullable();
                $table->tinyInteger('inactive')->default(0);
            });
        }

        if (! Schema::hasTable('tb_user_parent_zone')) {
            Schema::create('tb_user_parent_zone', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('parent_zone_id');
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

        if (! Schema::hasTable('tb_user_role')) {
            Schema::create('tb_user_role', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('role_id');
            });
        }
    }
}
