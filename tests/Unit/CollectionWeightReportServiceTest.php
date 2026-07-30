<?php

namespace Tests\Unit;

use App\Services\Reports\CollectionWeightReportService;
use App\Services\Reports\TankCountByLocationReportService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CollectionWeightReportServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SchemaCache::reset();
        $this->createSchema();
        $this->seedSample();
    }

    protected function tearDown(): void
    {
        foreach ([
            'tb_transaction_dtl',
            'tb_transaction',
            'tb_waste_type',
            'tb_car',
            'tb_user',
            'tb_factory',
            'tb_hospital',
            'tb_parent_zone',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        SchemaCache::reset();
        parent::tearDown();
    }

    public function test_route_only_filter_returns_rows_without_hospital(): void
    {
        $service = new CollectionWeightReportService;
        $request = Request::create('/reports/collection-weights', 'GET', [
            'date_from' => '2026-07-10',
            'date_to' => '2026-07-10',
            'route_id' => 10,
            'mode' => 'summary',
            'run' => 1,
        ]);

        $result = $service->build($request);

        $this->assertGreaterThanOrEqual(1, $result['rows']->count());
        $this->assertSame(0, (int) $result['filters']['hospital_id']);
        $this->assertEqualsWithDelta(100.5, (float) $result['totals']['waste_weight'], 0.01);
    }

    public function test_summary_splits_waste_types(): void
    {
        $service = new CollectionWeightReportService;
        $request = Request::create('/', 'GET', [
            'date_from' => '2026-07-11',
            'date_to' => '2026-07-11',
            'hospital_id' => 2,
            'mode' => 'summary',
        ]);

        $result = $service->build($request);
        $names = $result['rows']->pluck('waste_name')->filter()->values()->all();

        $this->assertContains('ขยะติดเชื้อ', $names);
        $this->assertContains('ขยะอันตราย', $names);
    }

    public function test_tank_count_by_route_only(): void
    {
        $service = new TankCountByLocationReportService;
        $request = Request::create('/', 'GET', [
            'date_from' => '2026-07-10',
            'date_to' => '2026-07-10',
            'route_id' => 10,
        ]);

        $result = $service->build($request);

        $this->assertSame(2, (int) $result['totals']['tank_count']);
        $this->assertGreaterThanOrEqual(1, $result['rows']->count());
    }

    public function test_inspection_note_excludes_record_number(): void
    {
        $service = new CollectionWeightReportService;
        $request = Request::create('/', 'GET', [
            'date_from' => '2026-07-10',
            'date_to' => '2026-07-10',
            'route_id' => 10,
            'mode' => 'inspection',
        ]);

        $result = $service->build($request);
        $this->assertGreaterThanOrEqual(1, $result['rows']->count());

        foreach ($result['rows'] as $row) {
            $note = (string) ($row->note ?? '');
            $ref = (string) ($row->ref_no ?? $row->transaction_id ?? '');
            $this->assertStringNotContainsString('(', $note);
            if ($ref !== '') {
                $this->assertStringNotContainsString($ref, $note);
            }
        }
    }

    public function test_default_filters_use_last_30_days_and_per_page_20(): void
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-07-30 12:00:00'));

        $filters = (new CollectionWeightReportService)->normalizeFilters(Request::create('/', 'GET'));

        $this->assertSame('2026-06-30', $filters['date_from']);
        $this->assertSame('2026-07-30', $filters['date_to']);
        $this->assertSame(20, $filters['per_page']);

        $filters40 = (new CollectionWeightReportService)->normalizeFilters(Request::create('/', 'GET', [
            'per_page' => 40,
        ]));
        $this->assertSame(40, $filters40['per_page']);

        $filtersInvalid = (new CollectionWeightReportService)->normalizeFilters(Request::create('/', 'GET', [
            'per_page' => 15,
        ]));
        $this->assertSame(20, $filtersInvalid['per_page']);

        \Carbon\Carbon::setTestNow();
    }

    public function test_build_paginate_returns_length_aware_paginator(): void
    {
        $result = (new CollectionWeightReportService)->build(Request::create('/', 'GET', [
            'date_from' => '2026-07-10',
            'date_to' => '2026-07-11',
            'mode' => 'summary',
            'per_page' => 20,
        ]), paginate: true);

        $this->assertInstanceOf(\Illuminate\Contracts\Pagination\LengthAwarePaginator::class, $result['rows']);
        $this->assertGreaterThanOrEqual(1, $result['rows']->total());
    }

    public function test_broad_date_range_is_capped_at_90_days(): void
    {
        $filters = (new CollectionWeightReportService)->normalizeFilters(Request::create('/', 'GET', [
            'date_from' => '2026-01-01',
            'date_to' => '2026-07-30',
        ]));

        $this->assertTrue($filters['date_capped']);
        $this->assertSame('2026-05-01', $filters['date_from']);
        $this->assertSame('2026-07-30', $filters['date_to']);
    }

    private function createSchema(): void
    {
        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_code')->nullable();
            $table->string('hospital_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('shot_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_waste_type', function (Blueprint $table) {
            $table->id();
            $table->string('waste_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->string('ref_no')->nullable();
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('worker_id1')->nullable();
            $table->unsignedBigInteger('worker_id2')->nullable();
            $table->unsignedBigInteger('worker_id3')->nullable();
            $table->unsignedBigInteger('worker_id4')->nullable();
            $table->unsignedBigInteger('worker_id5')->nullable();
            $table->string('time_in')->nullable();
            $table->string('time_out')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->decimal('tank_weight', 12, 2)->default(0);
            $table->decimal('waste_weight', 12, 2)->default(0);
            $table->decimal('tank_waste_weight', 12, 2)->default(0);
            $table->integer('seq')->default(1);
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });
    }

    private function seedSample(): void
    {
        DB::table('tb_parent_zone')->insert([
            ['id' => 1, 'parent_id' => null, 'parent_zone_code' => 'C', 'parent_zone_name' => 'ภาคกลาง', 'inactive' => 0],
            ['id' => 10, 'parent_id' => 1, 'parent_zone_code' => '02', 'parent_zone_name' => 'สาย 02', 'inactive' => 0],
        ]);
        DB::table('tb_hospital')->insert([
            ['id' => 1, 'hospital_code' => 'H1', 'hospital_name' => 'รพ.ทดสอบ A', 'inactive' => 0],
            ['id' => 2, 'hospital_code' => 'TU', 'hospital_name' => 'รพ.ธรรมศาสตร์ฯ', 'inactive' => 0],
        ]);
        DB::table('tb_factory')->insert([
            ['id' => 1, 'full_name' => 'ศูนย์ทดสอบ', 'shot_name' => 'ศูนย์ท', 'inactive' => 0],
        ]);
        DB::table('tb_user')->insert([
            ['id' => 1, 'uname' => 'driver1', 'full_name' => 'คนขับหนึ่ง', 'inactive' => 0],
        ]);
        DB::table('tb_car')->insert([
            ['id' => 1, 'car_no' => '55-3041', 'inactive' => 0],
        ]);
        DB::table('tb_waste_type')->insert([
            ['id' => 1, 'waste_name' => 'ขยะติดเชื้อ', 'inactive' => 0],
            ['id' => 2, 'waste_name' => 'ขยะอันตราย', 'inactive' => 0],
        ]);

        DB::table('tb_transaction')->insert([
            [
                'id' => 100,
                'ref_no' => '079756919',
                'doc_date' => '2026-07-10',
                'hospital_id' => 1,
                'factory_id' => 1,
                'driver_id' => 1,
                'car_id' => 1,
                'route_parent_zone_id' => 10,
                'waste_type_id' => 1,
                'time_in' => '09:00',
                'time_out' => '09:30',
                'inactive' => 0,
            ],
            [
                'id' => 101,
                'ref_no' => '079767080',
                'doc_date' => '2026-07-11',
                'hospital_id' => 2,
                'factory_id' => 1,
                'driver_id' => 1,
                'car_id' => 1,
                'route_parent_zone_id' => 10,
                'waste_type_id' => 1,
                'time_in' => '10:00',
                'time_out' => '10:30',
                'inactive' => 0,
            ],
            [
                'id' => 102,
                'ref_no' => '079767081',
                'doc_date' => '2026-07-11',
                'hospital_id' => 2,
                'factory_id' => 1,
                'driver_id' => 1,
                'car_id' => 1,
                'route_parent_zone_id' => 10,
                'waste_type_id' => 2,
                'time_in' => '11:00',
                'time_out' => '11:20',
                'inactive' => 0,
            ],
        ]);

        DB::table('tb_transaction_dtl')->insert([
            ['transaction_id' => 100, 'waste_type_id' => 1, 'tank_weight' => 10, 'waste_weight' => 50.25, 'tank_waste_weight' => 60.25, 'seq' => 1, 'inactive' => 0],
            ['transaction_id' => 100, 'waste_type_id' => 1, 'tank_weight' => 10, 'waste_weight' => 50.25, 'tank_waste_weight' => 60.25, 'seq' => 2, 'inactive' => 0],
            ['transaction_id' => 101, 'waste_type_id' => 1, 'tank_weight' => 0, 'waste_weight' => 200, 'tank_waste_weight' => 200, 'seq' => 1, 'inactive' => 0],
            ['transaction_id' => 102, 'waste_type_id' => 2, 'tank_weight' => 0, 'waste_weight' => 80, 'tank_waste_weight' => 80, 'seq' => 1, 'inactive' => 0],
        ]);
    }
}
