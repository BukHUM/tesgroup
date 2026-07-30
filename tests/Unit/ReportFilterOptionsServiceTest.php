<?php

namespace Tests\Unit;

use App\Services\Reports\ReportFilterOptionsService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportFilterOptionsServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();
        foreach ([
            'tb_transaction', 'tb_transaction_dtl', 'tb_hospital', 'tb_user', 'tb_car',
            'tb_factory', 'tb_waste_type', 'tb_parent_zone',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_parent_zone', function (Blueprint $t) {
            $t->increments('id');
            $t->string('parent_zone_code')->nullable();
            $t->string('parent_zone_name')->nullable();
            $t->unsignedInteger('parent_id')->nullable();
            $t->boolean('applies_all_regions')->default(false);
            $t->tinyInteger('inactive')->default(0);
        });
        Schema::create('tb_hospital', function (Blueprint $t) {
            $t->increments('id');
            $t->string('hospital_name')->nullable();
            $t->string('hospital_code')->nullable();
            $t->tinyInteger('inactive')->default(0);
        });
        Schema::create('tb_user', function (Blueprint $t) {
            $t->increments('id');
            $t->string('full_name')->nullable();
            $t->string('uname')->nullable();
            $t->tinyInteger('inactive')->default(0);
        });
        Schema::create('tb_car', function (Blueprint $t) {
            $t->increments('id');
            $t->string('car_no')->nullable();
            $t->tinyInteger('inactive')->default(0);
        });
        Schema::create('tb_factory', function (Blueprint $t) {
            $t->increments('id');
            $t->string('full_name')->nullable();
            $t->string('shot_name')->nullable();
            $t->tinyInteger('inactive')->default(0);
        });
        Schema::create('tb_waste_type', function (Blueprint $t) {
            $t->increments('id');
            $t->string('waste_name')->nullable();
            $t->tinyInteger('inactive')->default(0);
        });
        Schema::create('tb_transaction', function (Blueprint $t) {
            $t->increments('id');
            $t->date('doc_date')->nullable();
            $t->unsignedInteger('route_parent_zone_id')->nullable();
            $t->unsignedInteger('hospital_id')->nullable();
            $t->unsignedInteger('driver_id')->nullable();
            $t->unsignedInteger('car_id')->nullable();
            $t->unsignedInteger('factory_id')->nullable();
            $t->unsignedInteger('waste_type_id')->nullable();
            $t->tinyInteger('inactive')->default(0);
        });
        Schema::create('tb_transaction_dtl', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('transaction_id');
            $t->unsignedInteger('waste_type_id')->nullable();
            $t->tinyInteger('inactive')->default(0);
        });

        // parent_id null = region; with parent = route in this schema? ParentZone::scopeRoutes
        DB::table('tb_parent_zone')->insert([
            ['id' => 1, 'parent_zone_code' => 'R1', 'parent_zone_name' => 'Region', 'parent_id' => null, 'applies_all_regions' => 0, 'inactive' => 0],
            ['id' => 10, 'parent_zone_code' => 'A', 'parent_zone_name' => 'Route A', 'parent_id' => 1, 'applies_all_regions' => 0, 'inactive' => 0],
            ['id' => 20, 'parent_zone_code' => 'B', 'parent_zone_name' => 'Route B', 'parent_id' => 1, 'applies_all_regions' => 0, 'inactive' => 0],
        ]);
        DB::table('tb_hospital')->insert([
            ['id' => 100, 'hospital_name' => 'Hosp A', 'hospital_code' => 'HA', 'inactive' => 0],
            ['id' => 200, 'hospital_name' => 'Hosp B', 'hospital_code' => 'HB', 'inactive' => 0],
            ['id' => 300, 'hospital_name' => 'Hosp Idle', 'hospital_code' => 'HI', 'inactive' => 0],
        ]);
        DB::table('tb_user')->insert([
            ['id' => 11, 'full_name' => 'Driver A', 'uname' => 'da', 'inactive' => 0],
            ['id' => 22, 'full_name' => 'Driver B', 'uname' => 'db', 'inactive' => 0],
        ]);
        DB::table('tb_car')->insert([
            ['id' => 7, 'car_no' => '1กก-1111', 'inactive' => 0],
            ['id' => 8, 'car_no' => '2ขข-2222', 'inactive' => 0],
        ]);
        DB::table('tb_waste_type')->insert([
            ['id' => 1, 'waste_name' => 'ติดเชื้อ', 'inactive' => 0],
            ['id' => 2, 'waste_name' => 'โควิด', 'inactive' => 0],
        ]);
        DB::table('tb_transaction')->insert([
            [
                'id' => 1,
                'doc_date' => '2026-07-10',
                'route_parent_zone_id' => 10,
                'hospital_id' => 100,
                'driver_id' => 11,
                'car_id' => 7,
                'factory_id' => null,
                'waste_type_id' => 1,
                'inactive' => 0,
            ],
            [
                'id' => 2,
                'doc_date' => '2026-07-12',
                'route_parent_zone_id' => 20,
                'hospital_id' => 200,
                'driver_id' => 22,
                'car_id' => 8,
                'factory_id' => null,
                'waste_type_id' => 2,
                'inactive' => 0,
            ],
        ]);
    }

    protected function tearDown(): void
    {
        foreach ([
            'tb_transaction_dtl', 'tb_transaction', 'tb_hospital', 'tb_user', 'tb_car',
            'tb_factory', 'tb_waste_type', 'tb_parent_zone',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        SchemaCache::reset();
        parent::tearDown();
    }

    public function test_all_routes_only_lists_entities_with_data(): void
    {
        $opts = app(ReportFilterOptionsService::class)->options('2026-07-01', '2026-07-31', 0);

        $hospitalIds = collect($opts['hospitalsForDropdown'])->pluck('id')->all();
        $this->assertEqualsCanonicalizing([100, 200], $hospitalIds);
        $this->assertNotContains(300, $hospitalIds);

        $routeIds = collect($opts['routesForDropdown'])->pluck('id')->all();
        $this->assertEqualsCanonicalizing([10, 20], $routeIds);
    }

    public function test_route_scope_limits_dependent_options(): void
    {
        $opts = app(ReportFilterOptionsService::class)->options('2026-07-01', '2026-07-31', 10);

        $this->assertEquals([100], collect($opts['hospitalsForDropdown'])->pluck('id')->all());
        $this->assertEquals([11], collect($opts['driversForDropdown'])->pluck('id')->all());
        $this->assertEquals([7], collect($opts['carsForDropdown'])->pluck('id')->all());
        $this->assertEquals([1], collect($opts['wasteTypes'])->pluck('id')->all());

        // routes list still shows all routes that have data in the date range
        $this->assertEqualsCanonicalizing([10, 20], collect($opts['routesForDropdown'])->pluck('id')->all());
    }
}
