<?php

namespace Tests\Unit;

use App\Models\Car;
use App\Services\LegacyCarParentZoneSyncService;
use App\Support\HospitalLegacyRouteMapper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyCarParentZoneSyncServiceTest extends TestCase
{
    private LegacyCarParentZoneSyncService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LegacyCarParentZoneSyncService;
        $this->createSchema();
        $this->seedRoutesAndHospital();
    }

    public function test_car_gets_single_top_route_from_transactions(): void
    {
        $this->seedCar(10, '84-3120');
        $this->seedTransaction(1, 10, 100, 201);
        $this->seedTransaction(2, 10, 100, 201);
        $this->seedTransaction(3, 10, 101, 202);

        $plan = $this->service->buildPlan();

        $this->assertCount(1, $plan['planned']);
        $this->assertSame(10, $plan['planned'][0]['car_id']);
        $this->assertSame([201], $plan['planned'][0]['to_routes']);
    }

    public function test_hospital_zone_id_maps_to_route_when_parent_zone_missing(): void
    {
        $this->seedCar(20, '70-1234');
        DB::table('tb_hospital')->insert([
            'id' => 300,
            'hospital_name' => 'Test Hospital',
            'zone_id' => '02',
            'parent_zone_id' => null,
            'inactive' => 0,
        ]);
        $this->seedTransaction(200, 20, 300, null);

        $plan = $this->service->buildPlan(onlyCarId: 20);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame([202], $plan['planned'][0]['to_routes']);
    }

    public function test_contract_car_id_adds_route_weight(): void
    {
        $this->seedCar(30, '81-9999');
        DB::table('tb_hospital_contract')->insert([
            'id' => 1,
            'car_id' => 30,
            'hospital_id' => 100,
            'inactive' => 0,
        ]);

        $plan = $this->service->buildPlan(onlyCarId: 30);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame([201], $plan['planned'][0]['to_routes']);
    }

    public function test_apply_plan_writes_car_parent_zone_rows(): void
    {
        $this->seedCar(40, '99-0001');
        $this->seedTransaction(300, 40, 100, 201);

        $plan = $this->service->buildPlan(onlyCarId: 40);
        $stats = $this->service->applyPlan($plan['planned']);

        $this->assertSame(1, $stats['cars']);
        $this->assertSame(1, $stats['links']);
        $this->assertSame(
            [201],
            DB::table('tb_car_parent_zone')->where('car_id', 40)->pluck('parent_zone_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function test_skips_car_without_evidence(): void
    {
        $this->seedCar(50, '88-8888');

        $plan = $this->service->buildPlan(onlyCarId: 50);

        $this->assertSame([], $plan['planned']);
        $this->assertSame(1, $plan['skipped_no_evidence']);
    }

    public function test_skips_sentinel_car(): void
    {
        DB::table('tb_car')->insert([
            'id' => 99,
            'car_no' => Car::SENTINEL_CAR_NO,
            'inactive' => 1,
        ]);
        $this->seedTransaction(400, 99, 100, 201);

        $plan = $this->service->buildPlan();

        $this->assertSame([], $plan['planned']);
        $this->assertSame(0, $plan['cars_scanned']);
    }

    public function test_max_routes_allows_multiple_assignments(): void
    {
        $this->seedCar(60, '55-5555');
        foreach ([201, 202, 203] as $i => $routeId) {
            $this->seedTransaction(500 + $i, 60, 100 + $i, $routeId);
        }

        $plan = $this->service->buildPlan(onlyCarId: 60, maxRoutes: 2);

        $this->assertCount(1, $plan['planned']);
        $this->assertCount(2, $plan['planned'][0]['to_routes']);
        $this->assertSame([201, 202], $plan['planned'][0]['to_routes']);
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

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no');
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_car_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
            $table->unique(['car_id', 'parent_zone_id']);
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_hospital_contract', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
    }

    private function seedRoutesAndHospital(): void
    {
        DB::table('tb_parent_zone')->insert([
            ['id' => 200, 'parent_id' => null, 'parent_zone_code' => 'BANGKOK', 'parent_zone_name' => 'กรุงเทพ', 'inactive' => 0],
            ['id' => 201, 'parent_id' => 200, 'parent_zone_code' => 'สาย 01', 'parent_zone_name' => 'สาย 01', 'inactive' => 0],
            ['id' => 202, 'parent_id' => 200, 'parent_zone_code' => 'สาย 02', 'parent_zone_name' => 'สาย 02', 'inactive' => 0],
            ['id' => 203, 'parent_id' => 200, 'parent_zone_code' => 'สาย 03', 'parent_zone_name' => 'สาย 03', 'inactive' => 0],
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 100,
            'hospital_name' => 'Hospital A',
            'zone_id' => '01',
            'parent_zone_id' => 201,
            'inactive' => 0,
        ]);

        for ($i = 1; $i <= 3; $i++) {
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

    private function seedCar(int $id, string $carNo): void
    {
        DB::table('tb_car')->insert([
            'id' => $id,
            'car_no' => $carNo,
            'inactive' => 0,
        ]);
    }

    private function seedTransaction(int $id, int $carId, int $hospitalId, ?int $routeId): void
    {
        DB::table('tb_transaction')->insert([
            'id' => $id,
            'hospital_id' => $hospitalId,
            'car_id' => $carId,
            'route_parent_zone_id' => $routeId,
            'inactive' => 0,
        ]);
    }
}
