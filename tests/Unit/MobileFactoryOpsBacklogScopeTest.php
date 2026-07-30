<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\MobileBacklogResolutionController;
use App\Models\ParentZone;
use App\Models\User;
use App\Services\Mobile\MobileFactoryOpsUserPolicy;
use App\Services\Mobile\MobileHomeCollectionStatsService;
use App\Services\Mobile\MobileOpenTransactionListQuery;
use App\Support\BacklogResolutionPolicy;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileFactoryOpsBacklogScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-07-30 20:00:00'));

        foreach ([
            'tb_user_department',
            'tb_department',
            'tb_user_parent_zone',
            'tb_parent_zone',
            'tb_transaction',
            'tb_hospital',
            'tb_user_roles',
            'tb_roles',
            'tb_app_settings',
            'tb_appversion',
            'tb_user',
        ] as $table) {
            Schema::dropIfExists($table);
        }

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

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->string('user_level', 10)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_appversion', function (Blueprint $table) {
            $table->id();
            $table->string('version_id')->nullable();
        });

        DB::table('tb_appversion')->insert(['version_id' => '1.0.0']);

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('zone_name')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->integer('inactive')->default(0);
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->default(0);
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('backlog_resolved_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('departure_started_at')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->string('time_out', 20)->nullable();
        });

        DB::table('tb_department')->insert([
            'dep_id' => '201',
            'dep_name' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ EQM',
            'inactive' => 0,
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 1,
            'hospital_name' => 'รพ.ทดสอบ',
            'inactive' => 0,
        ]);

        $routeId = DB::table('tb_parent_zone')->insertGetId([
            'zone_name' => 'สาย 01',
            'inactive' => 0,
        ]);

        DB::table('tb_transaction')->insert([
            [
                'inactive' => 0,
                'doc_date' => '2026-07-28',
                'hospital_id' => 1,
                'route_parent_zone_id' => $routeId,
                'driver_id' => 99,
                'completed_at' => null,
                'backlog_resolved_at' => null,
            ],
            [
                'inactive' => 0,
                'doc_date' => '2026-07-29',
                'hospital_id' => 1,
                'route_parent_zone_id' => $routeId,
                'driver_id' => 99,
                'completed_at' => null,
                'backlog_resolved_at' => null,
            ],
            [
                'inactive' => 0,
                'doc_date' => '2026-07-29',
                'hospital_id' => 1,
                'route_parent_zone_id' => 999,
                'driver_id' => 88,
                'completed_at' => null,
                'backlog_resolved_at' => null,
            ],
        ]);

        $this->routeId = $routeId;
    }

    private int $routeId;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_factory_ops_uses_work_routes_stats_scope(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->assertTrue(app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user));
        $this->assertFalse(MobileOpenTransactionListQuery::appliesEmployeePersonnelScope($user));
        $this->assertTrue(MobileOpenTransactionListQuery::appliesWorkRouteListScope($user));

        $scope = app(MobileHomeCollectionStatsService::class)->resolveStatsScope($user);
        $this->assertSame(MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES, $scope);
    }

    public function test_factory_ops_sees_backlog_on_assigned_work_route(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $count = app(MobileOpenTransactionListQuery::class)
            ->countHospitalPastPendingForUser($user);

        $this->assertSame(2, $count);

        $scopeCount = (new \ReflectionClass(MobileHomeCollectionStatsService::class))
            ->getMethod('countPastPendingForScope');
        $scopeCount->setAccessible(true);
        $viaStatsScope = $scopeCount->invoke(
            app(MobileHomeCollectionStatsService::class),
            $user,
            MobileHomeCollectionStatsService::SCOPE_WORK_ROUTES,
        );
        $this->assertSame(2, $viaStatsScope);
    }

    public function test_driver_still_uses_employee_personnel_scope(): void
    {
        DB::table('tb_department')->insert([
            'dep_id' => '101',
            'dep_name' => 'พนักงานเก็บขน',
            'inactive' => 0,
        ]);

        $userId = DB::table('tb_user')->insertGetId([
            'full_name' => 'คนขับ',
            'uname' => 'driver1',
            'user_level' => '101',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::query()->findOrFail($userId);
        $zone = ParentZone::query()->findOrFail($this->routeId);
        $user->setRelation('workRoutes', collect([$zone]));
        $user->setRelation('departments', collect([(object) ['dep_id' => '101']]));

        $this->assertFalse(app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user));
        $this->assertTrue(MobileOpenTransactionListQuery::appliesEmployeePersonnelScope($user));
        $this->assertFalse(MobileOpenTransactionListQuery::appliesWorkRouteListScope($user));
    }

    public function test_factory_ops_can_resolve_backlog_rows_on_assigned_route(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->assertTrue(BacklogResolutionPolicy::canResolve($user));
        $this->assertTrue($this->canAccess($user, [1, 2]));
    }

    public function test_factory_ops_denied_for_row_outside_assigned_route(): void
    {
        $user = $this->makeFactoryOpsUserWithRoute();

        $this->assertFalse($this->canAccess($user, [1, 3]));

        $detail = $this->invokeController('scopeDenialDetail', $user, [1, 3]);
        $this->assertSame([3], $detail['denied_ids']);
        $this->assertSame([$this->routeId], $detail['routes']);
        $this->assertSame([999], $detail['denied_routes']);
    }

    public function test_driver_resolve_scope_still_matches_personnel(): void
    {
        DB::table('tb_department')->insert([
            'dep_id' => '101',
            'dep_name' => 'พนักงานเก็บขน',
            'inactive' => 0,
        ]);

        $userId = DB::table('tb_user')->insertGetId([
            'full_name' => 'คนขับ',
            'uname' => 'driver2',
            'user_level' => '101',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_transaction')->where('id', 1)->update(['driver_id' => $userId]);

        $user = User::query()->findOrFail($userId);
        $user->setRelation('workRoutes', collect([ParentZone::query()->findOrFail($this->routeId)]));
        $user->setRelation('departments', collect([(object) ['dep_id' => '101']]));

        $this->assertTrue($this->canAccess($user, [1]));
        $this->assertFalse($this->canAccess($user, [1, 2]));
    }

    /**
     * @param  list<int>  $ids
     */
    private function canAccess(User $user, array $ids): bool
    {
        return (bool) $this->invokeController('userCanAccessTransactions', $user, $ids);
    }

    /**
     * @param  list<int>  $ids
     */
    private function invokeController(string $method, User $user, array $ids): mixed
    {
        $controller = app(MobileBacklogResolutionController::class);
        $ref = new \ReflectionMethod($controller, $method);
        $ref->setAccessible(true);

        return $ref->invoke($controller, $user, $ids);
    }

    private function makeFactoryOpsUserWithRoute(): User
    {
        $userId = DB::table('tb_user')->insertGetId([
            'full_name' => 'พนักงาน EQM',
            'uname' => 'eqm.ops',
            'user_level' => '201',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $userId,
            'parent_zone_id' => $this->routeId,
        ]);

        return User::query()->with(['workRoutes', 'departments'])->findOrFail($userId);
    }
}
