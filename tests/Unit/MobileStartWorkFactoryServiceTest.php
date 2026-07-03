<?php

namespace Tests\Unit;

use App\Models\Factory;
use App\Models\ParentZone;
use App\Models\User;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Services\Mobile\MobileStartWorkFactoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MobileStartWorkFactoryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        $this->mock(MobileRemoteConfigService::class, function ($mock): void {
            $mock->shouldReceive('factoryCheckinRadiusKm')->andReturn(1.0);
            $mock->shouldReceive('shouldShowAllStartWorkFactoriesForUser')->andReturn(false);
        });

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->string('parent_zone_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->boolean('applies_all_regions')->default(false);
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('shot_name')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname');
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('user_level')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_user_factory', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('factory_id');
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date');
            $table->unsignedBigInteger('hospital_id');
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('waste_type_id');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
        });
    }

    #[Test]
    public function it_returns_factories_from_today_transactions_first(): void
    {
        $route = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'สาย 01',
            'inactive' => 0,
        ]);
        $factory = Factory::query()->create([
            'inactive' => 0,
            'parent_zone_id' => $route->id,
            'full_name' => 'โroง A',
        ]);
        $otherFactory = Factory::query()->create([
            'inactive' => 0,
            'full_name' => 'โroง B',
        ]);

        $driver = User::query()->create([
            'uname' => 'driver01',
            'full_name' => 'Driver',
            'email' => 'driver@test.local',
            'password' => 'secret',
            'user_level' => '501',
            'inactive' => 0,
        ]);
        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $driver->id,
            'parent_zone_id' => $route->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'driver_id' => $driver->id,
            'factory_id' => $factory->id,
            'hospital_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $options = app(MobileStartWorkFactoryService::class)->optionsForUser($driver);

        $this->assertSame(MobileStartWorkFactoryService::SOURCE_TRANSACTION, $options['source']);
        $this->assertSame((int) $factory->id, $options['primary_factory_id']);
        $this->assertSame([(int) $factory->id], array_column($options['factories'], 'id'));
        $this->assertNotContains((int) $otherFactory->id, array_column($options['factories'], 'id'));
    }

    #[Test]
    public function it_falls_back_to_work_route_factories_when_no_transactions(): void
    {
        $route = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'สาย 01',
            'inactive' => 0,
        ]);
        $factory = Factory::query()->create([
            'inactive' => 0,
            'parent_zone_id' => $route->id,
            'full_name' => 'โroงสาย 01',
        ]);

        $worker = User::query()->create([
            'uname' => 'worker01',
            'full_name' => 'Worker',
            'email' => 'worker@test.local',
            'password' => 'secret',
            'user_level' => '101',
            'inactive' => 0,
        ]);
        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $worker->id,
            'parent_zone_id' => $route->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $options = app(MobileStartWorkFactoryService::class)->optionsForUser($worker);

        $this->assertSame(MobileStartWorkFactoryService::SOURCE_WORK_ROUTE, $options['source']);
        $this->assertSame([(int) $factory->id], array_column($options['factories'], 'id'));
    }

    #[Test]
    public function it_falls_back_to_region_factories_when_route_has_no_direct_factory(): void
    {
        $region = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'ภาคกลาง',
            'inactive' => 0,
        ]);
        $route = ParentZone::query()->create([
            'parent_id' => $region->id,
            'parent_zone_name' => 'สาย 07',
            'inactive' => 0,
        ]);
        $factory = Factory::query()->create([
            'inactive' => 0,
            'parent_zone_id' => $region->id,
            'full_name' => 'โรงภาคกลาง',
        ]);

        $worker = User::query()->create([
            'uname' => 'worker03',
            'full_name' => 'Worker Three',
            'email' => 'worker3@test.local',
            'password' => 'secret',
            'user_level' => '101',
            'inactive' => 0,
        ]);
        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $worker->id,
            'parent_zone_id' => $route->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $options = app(MobileStartWorkFactoryService::class)->optionsForUser($worker);

        $this->assertSame(MobileStartWorkFactoryService::SOURCE_WORK_ROUTE, $options['source']);
        $this->assertSame([(int) $factory->id], array_column($options['factories'], 'id'));
    }

    #[Test]
    public function it_uses_user_assigned_factories_before_work_route_fallback(): void
    {
        $route = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'สาย 01',
            'inactive' => 0,
        ]);
        $assigned = Factory::query()->create([
            'inactive' => 0,
            'full_name' => 'โroงที่กำหนด',
        ]);
        Factory::query()->create([
            'inactive' => 0,
            'parent_zone_id' => $route->id,
            'full_name' => 'โroงจากสาย',
        ]);

        $worker = User::query()->create([
            'uname' => 'worker04',
            'full_name' => 'Worker Four',
            'email' => 'worker4@test.local',
            'password' => 'secret',
            'user_level' => '101',
            'inactive' => 0,
        ]);
        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $worker->id,
            'parent_zone_id' => $route->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_user_factory')->insert([
            'user_id' => $worker->id,
            'factory_id' => $assigned->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $options = app(MobileStartWorkFactoryService::class)->optionsForUser($worker);

        $this->assertSame(MobileStartWorkFactoryService::SOURCE_USER_ASSIGNMENT, $options['source']);
        $this->assertSame([(int) $assigned->id], array_column($options['factories'], 'id'));
        $this->assertSame((int) $assigned->id, $options['primary_factory_id']);
    }

    #[Test]
    public function it_sets_primary_from_user_assignment_when_showing_all_factories(): void
    {
        $this->mock(MobileRemoteConfigService::class, function ($mock): void {
            $mock->shouldReceive('factoryCheckinRadiusKm')->andReturn(1.0);
            $mock->shouldReceive('shouldShowAllStartWorkFactoriesForUser')->andReturn(true);
        });

        $assigned = Factory::query()->create([
            'inactive' => 0,
            'full_name' => 'โรงอุดร',
        ]);
        Factory::query()->create([
            'inactive' => 0,
            'full_name' => 'โรงอื่น',
        ]);

        $worker = User::query()->create([
            'uname' => 'TESM518',
            'full_name' => 'Driver',
            'email' => 'tesm518@test.local',
            'password' => 'secret',
            'user_level' => '101',
            'inactive' => 0,
        ]);
        DB::table('tb_user_factory')->insert([
            'user_id' => $worker->id,
            'factory_id' => $assigned->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $options = app(MobileStartWorkFactoryService::class)->optionsForUser($worker);

        $this->assertSame(MobileStartWorkFactoryService::SOURCE_ALL_CONFIGURED, $options['source']);
        $this->assertSame((int) $assigned->id, $options['primary_factory_id']);
    }

    #[Test]
    public function it_falls_back_when_transaction_factory_is_inactive(): void
    {
        $route = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'อุดรธานี',
            'inactive' => 0,
        ]);
        $activeFactory = Factory::query()->create([
            'inactive' => 0,
            'parent_zone_id' => $route->id,
            'full_name' => 'โรงอุดร',
        ]);
        $inactiveFactory = Factory::query()->create([
            'inactive' => 1,
            'full_name' => 'โรงปิดแล้ว',
        ]);

        $driver = User::query()->create([
            'uname' => 'driver_inactive_tx',
            'full_name' => 'Driver',
            'email' => 'driver_inactive@test.local',
            'password' => 'secret',
            'user_level' => '501',
            'inactive' => 0,
        ]);
        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $driver->id,
            'parent_zone_id' => $route->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'driver_id' => $driver->id,
            'factory_id' => $inactiveFactory->id,
            'hospital_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $options = app(MobileStartWorkFactoryService::class)->optionsForUser($driver);

        $this->assertSame(MobileStartWorkFactoryService::SOURCE_WORK_ROUTE, $options['source']);
        $this->assertSame([(int) $activeFactory->id], array_column($options['factories'], 'id'));
    }

    #[Test]
    public function factory_allowed_for_user_respects_scope(): void
    {
        $route = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'สาย 01',
            'inactive' => 0,
        ]);
        $allowed = Factory::query()->create(['inactive' => 0, 'parent_zone_id' => $route->id]);
        $blocked = Factory::query()->create(['inactive' => 0]);

        $worker = User::query()->create([
            'uname' => 'worker02',
            'full_name' => 'Worker Two',
            'email' => 'worker2@test.local',
            'password' => 'secret',
            'user_level' => '101',
            'inactive' => 0,
        ]);
        DB::table('tb_user_parent_zone')->insert([
            'user_id' => $worker->id,
            'parent_zone_id' => $route->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = app(MobileStartWorkFactoryService::class);
        $workerFresh = User::query()->find($worker->id);

        $this->assertTrue($service->factoryAllowedForUser($workerFresh, (int) $allowed->id));
        $this->assertFalse($service->factoryAllowedForUser($workerFresh, (int) $blocked->id));
    }
}
