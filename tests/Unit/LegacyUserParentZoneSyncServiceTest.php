<?php

namespace Tests\Unit;

use App\Services\LegacyUserParentZoneSyncService;
use App\Support\HospitalLegacyRouteMapper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyUserParentZoneSyncServiceTest extends TestCase
{
    private LegacyUserParentZoneSyncService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LegacyUserParentZoneSyncService;
        $this->createSchema();
        $this->seedRoutesAndHospital();
    }

    public function test_field_worker_gets_single_top_route_from_transactions(): void
    {
        $this->seedUser(10, '501', 'driver01');
        $this->seedTransaction(1, 10, 100, 201);
        $this->seedTransaction(2, 10, 100, 201);
        $this->seedTransaction(3, 10, 101, 202);

        $plan = $this->service->buildPlan();

        $this->assertCount(1, $plan['planned']);
        $this->assertSame(10, $plan['planned'][0]['user_id']);
        $this->assertSame([201], $plan['planned'][0]['to_routes']);
    }

    public function test_collector_gets_single_route_from_worker_junction(): void
    {
        $this->seedUser(20, '101', 'worker01');
        DB::table('tb_transaction')->insert([
            'id' => 50,
            'hospital_id' => 100,
            'driver_id' => 99,
            'route_parent_zone_id' => 201,
            'inactive' => 0,
        ]);
        DB::table('tb_transaction_worker')->insert([
            'transaction_id' => 50,
            'user_id' => 20,
            'role' => 'worker',
            'seq' => 1,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $plan = $this->service->buildPlan(onlyUserId: 20);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame([201], $plan['planned'][0]['to_routes']);
    }

    public function test_eqm_staff_can_receive_up_to_five_routes(): void
    {
        $this->seedUser(30, '201', 'eqm01');
        foreach ([201, 202, 203, 204, 205, 206] as $i => $routeId) {
            $this->seedTransaction(100 + $i, 30, 100 + $i, $routeId);
        }

        $plan = $this->service->buildPlan(onlyUserId: 30);

        $this->assertCount(1, $plan['planned']);
        $this->assertCount(5, $plan['planned'][0]['to_routes']);
        $this->assertSame([201, 202, 203, 204, 205], $plan['planned'][0]['to_routes']);
    }

    public function test_hospital_zone_id_maps_to_route_when_parent_zone_missing(): void
    {
        $this->seedUser(40, '501', 'driver02');
        DB::table('tb_hospital')->insert([
            'id' => 300,
            'hospital_name' => 'Test Hospital',
            'zone_id' => '02',
            'parent_zone_id' => null,
            'inactive' => 0,
        ]);
        $this->seedTransaction(200, 40, 300, null);

        $plan = $this->service->buildPlan(onlyUserId: 40);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame([202], $plan['planned'][0]['to_routes']);
    }

    public function test_apply_plan_writes_user_parent_zone_rows(): void
    {
        $this->seedUser(50, '101', 'worker02');
        $this->seedTransaction(300, 50, 100, 201);

        $plan = $this->service->buildPlan(onlyUserId: 50);
        $stats = $this->service->applyPlan($plan['planned']);

        $this->assertSame(1, $stats['users']);
        $this->assertSame(1, $stats['links']);
        $this->assertSame(
            [201],
            DB::table('tb_user_parent_zone')->where('user_id', 50)->pluck('parent_zone_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function test_skips_user_without_transaction_evidence(): void
    {
        $this->seedUser(60, '501', 'driver03');

        $plan = $this->service->buildPlan(onlyUserId: 60);

        $this->assertSame([], $plan['planned']);
        $this->assertSame(1, $plan['skipped_no_evidence']);
    }

    public function test_reads_driver_from_transaction_header_when_junction_empty(): void
    {
        $this->seedUser(70, '501', 'driver04');

        DB::table('tb_transaction')->insert([
            'id' => 701,
            'hospital_id' => 100,
            'driver_id' => 70,
            'route_parent_zone_id' => 201,
            'inactive' => 0,
        ]);

        $plan = $this->service->buildPlan(onlyUserId: 70);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame([201], $plan['planned'][0]['to_routes']);
    }

    public function test_remapped_legacy_transaction_user_id_assigns_route_to_current_user(): void
    {
        DB::table('tb_user')->insert([
            'id' => 9001,
            'uname' => 'TESM563',
            'user_code' => 'TESM563',
            'user_level' => '101',
            'inactive' => 0,
        ]);
        DB::table('tb_user_department')->insert([
            'user_id' => 9001,
            'dep_id' => '101',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $csv = tempnam(sys_get_temp_dir(), 'tb_user_');
        file_put_contents($csv, implode("\n", [
            '"id","uname","user_code","user_level"',
            '94,tesm155,TESM563,"101"',
        ]));

        DB::table('tb_transaction')->insert([
            'id' => 900,
            'hospital_id' => 100,
            'driver_id' => 94,
            'route_parent_zone_id' => 201,
            'inactive' => 0,
        ]);
        DB::table('tb_transaction_worker')->insert([
            'transaction_id' => 900,
            'user_id' => 94,
            'role' => 'worker',
            'seq' => 1,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $plan = $this->service->buildPlan(onlyUserId: 9001, csvPath: $csv);
        unlink($csv);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame(9001, $plan['planned'][0]['user_id']);
        $this->assertSame([201], $plan['planned'][0]['to_routes']);
    }

    private function createSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('applies_all_regions')->default(false);
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name');
            $table->string('zone_id')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code', 20)->nullable();
            $table->string('full_name')->nullable();
            $table->string('user_level', 5)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_user_department', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('dep_id', 5);
            $table->timestamps();
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
            $table->unique(['user_id', 'parent_zone_id']);
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20);
            $table->unsignedSmallInteger('seq')->default(1);
            $table->unsignedSmallInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    private function seedRoutesAndHospital(): void
    {
        DB::table('tb_parent_zone')->insert([
            ['id' => 200, 'parent_id' => null, 'parent_zone_code' => 'BANGKOK', 'parent_zone_name' => 'กรุงเทพ', 'inactive' => 0],
            ['id' => 201, 'parent_id' => 200, 'parent_zone_code' => 'สาย 01', 'parent_zone_name' => 'สาย 01', 'inactive' => 0],
            ['id' => 202, 'parent_id' => 200, 'parent_zone_code' => 'สาย 02', 'parent_zone_name' => 'สาย 02', 'inactive' => 0],
            ['id' => 203, 'parent_id' => 200, 'parent_zone_code' => 'สาย 03', 'parent_zone_name' => 'สาย 03', 'inactive' => 0],
            ['id' => 204, 'parent_id' => 200, 'parent_zone_code' => 'สาย 04', 'parent_zone_name' => 'สาย 04', 'inactive' => 0],
            ['id' => 205, 'parent_id' => 200, 'parent_zone_code' => 'สาย 05', 'parent_zone_name' => 'สาย 05', 'inactive' => 0],
            ['id' => 206, 'parent_id' => 200, 'parent_zone_code' => 'สาย 06', 'parent_zone_name' => 'สาย 06', 'inactive' => 0],
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 100,
            'hospital_name' => 'Hospital A',
            'zone_id' => '01',
            'parent_zone_id' => 201,
            'inactive' => 0,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            DB::table('tb_hospital')->insert([
                'id' => 100 + $i,
                'hospital_name' => 'Hospital '.$i,
                'zone_id' => str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'parent_zone_id' => 200 + $i,
                'inactive' => 0,
            ]);
        }

        HospitalLegacyRouteMapper::routeMap();
    }

    private function seedUser(int $id, string $depId, string $uname): void
    {
        DB::table('tb_user')->insert([
            'id' => $id,
            'uname' => $uname,
            'full_name' => $uname,
            'user_level' => $depId,
            'inactive' => 0,
        ]);
        DB::table('tb_user_department')->insert([
            'user_id' => $id,
            'dep_id' => $depId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function seedTransaction(int $id, int $driverId, int $hospitalId, ?int $routeId): void
    {
        DB::table('tb_transaction')->insert([
            'id' => $id,
            'hospital_id' => $hospitalId,
            'driver_id' => $driverId,
            'route_parent_zone_id' => $routeId,
            'inactive' => 0,
        ]);
        DB::table('tb_transaction_worker')->insert([
            'transaction_id' => $id,
            'user_id' => $driverId,
            'role' => 'driver',
            'seq' => 1,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
