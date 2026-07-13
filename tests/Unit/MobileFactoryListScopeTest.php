<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileOpenTransactionListQuery;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileFactoryListScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_tank_no_scan');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_waste_type');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date');
            $table->string('ref_no')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('waste_type_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedInteger('qty')->default(0);
            $table->string('tankcar')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('time_in')->nullable();
            $table->timestamp('time_out')->nullable();
            $table->timestamp('departure_started_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
            $table->timestamp('factory_checked_in_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('shot_name')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('address')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_waste_type', function (Blueprint $table) {
            $table->id();
            $table->string('waste_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->decimal('waste_weight', 10, 2)->default(0);
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_no_scan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('qr_id');
            $table->string('qr');
            $table->integer('tn_id')->default(-1);
            $table->string('dt_group', 10);
            $table->unsignedBigInteger('group_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->string('newscan', 5)->default('0');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    public function test_build_truck_load_summary_aggregates_bins_and_weights(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_user')->insert([
            'id' => 160,
            'email' => 'driver@test.local',
            'password' => 'x',
            'uname' => 'driver160',
            'full_name' => 'Driver A',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 10,
            'hospital_name' => 'รพ.ทดสอบ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory')->insert([
            'id' => 3,
            'shot_name' => 'โรงเผา',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_car')->insert([
            'id' => 26,
            'car_no' => 'กข-1234',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 160,
            'hospital_id' => 10,
            'factory_id' => 3,
            'car_id' => 26,
            'hospital_checked_out_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_no_scan')->insert([
            [
                'qr_id' => 1,
                'qr' => 'BIN-1',
                'tn_id' => -1,
                'dt_group' => 'car',
                'group_id' => 26,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'qr_id' => 2,
                'qr' => 'BIN-2',
                'tn_id' => -1,
                'dt_group' => 'car',
                'group_id' => 26,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txId,
            'tank_weight' => 20.5,
            'waste_weight' => 50.0,
            'tank_waste_weight' => 70.5,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $user = User::query()->find(160);
        $rows = [(object) [
            'id' => $txId,
            'car_id' => 26,
            'car_no' => 'กข-1234',
            'status' => 'en_route_factory',
        ]];

        $summary = app(MobileOpenTransactionListQuery::class)->buildTruckLoadSummaryForUser($user, $rows);

        $this->assertSame(26, $summary['car_id']);
        $this->assertSame('กข-1234', $summary['car_no']);
        $this->assertSame(2, $summary['bin_count']);
        $this->assertSame(0, $summary['bag_count']);
        $this->assertSame(20.5, $summary['tank_weight_kg']);
        $this->assertSame(50.0, $summary['waste_weight_kg']);
    }

    public function test_build_truck_load_summary_counts_bags_for_tankcar_n(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_user')->insert([
            'id' => 162,
            'email' => 'bag@test.local',
            'password' => 'x',
            'uname' => 'bag162',
            'full_name' => 'Bag Driver',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 12,
            'hospital_name' => 'คลินิกถุง',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory')->insert([
            'id' => 5,
            'shot_name' => 'นนทบุรี',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_car')->insert([
            'id' => 3120,
            'car_no' => '84-3120',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 162,
            'hospital_id' => 12,
            'factory_id' => 5,
            'car_id' => 3120,
            'tankcar' => 'N',
            'qty' => 4,
            'hospital_checked_out_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txId,
            'tank_weight' => 0,
            'waste_weight' => 200.0,
            'tank_waste_weight' => 200.0,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $user = User::query()->find(162);
        $rows = [(object) [
            'id' => $txId,
            'car_id' => 3120,
            'car_no' => '84-3120',
            'tankcar' => 'N',
            'transaction_qty' => 4,
            'status' => 'en_route_factory',
        ]];

        $summary = app(MobileOpenTransactionListQuery::class)->buildTruckLoadSummaryForUser($user, $rows);

        $this->assertSame(3120, $summary['car_id']);
        $this->assertSame(0, $summary['bin_count']);
        $this->assertSame(4, $summary['bag_count']);
        $this->assertSame(200.0, $summary['waste_weight_kg']);
    }

    public function test_build_truck_load_summary_counts_weight_only_row_as_bag(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_user')->insert([
            'id' => 163,
            'email' => 'weight@test.local',
            'password' => 'x',
            'uname' => 'weight163',
            'full_name' => 'Weight Driver',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 13,
            'hospital_name' => 'คลินิกมณเฑียร',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory')->insert([
            'id' => 6,
            'shot_name' => 'บางปู',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_car')->insert([
            'id' => 5893,
            'car_no' => '84-5893',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 163,
            'hospital_id' => 13,
            'factory_id' => 6,
            'car_id' => 5893,
            'tankcar' => 'Y',
            'qty' => 0,
            'hospital_checked_out_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_dtl')->insert([
            'transaction_id' => $txId,
            'tank_weight' => 0,
            'waste_weight' => 480.0,
            'tank_waste_weight' => 480.0,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $user = User::query()->find(163);
        $rows = [(object) [
            'id' => $txId,
            'car_id' => 5893,
            'car_no' => '84-5893',
            'tankcar' => 'Y',
            'qty' => 0,
            'sum_wg' => 480.0,
            'status' => 'en_route_factory',
        ]];

        $summary = app(MobileOpenTransactionListQuery::class)->buildTruckLoadSummaryForUser($user, $rows);

        $this->assertSame(0, $summary['bin_count']);
        $this->assertSame(1, $summary['bag_count']);
        $this->assertSame(480.0, $summary['waste_weight_kg']);
    }

    public function test_build_truck_load_summary_ignores_other_cars_and_prefers_majority(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_user')->insert([
            'id' => 161,
            'email' => 'admin@test.local',
            'password' => 'x',
            'uname' => 'admin161',
            'full_name' => 'Admin',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 11,
            'hospital_name' => 'คลินิก',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory')->insert([
            'id' => 4,
            'shot_name' => 'บางปู',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_car')->insert([
            ['id' => 84, 'car_no' => '84-5893', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 99, 'car_no' => '99-0001', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $txMajor = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 161,
            'hospital_id' => 11,
            'factory_id' => 4,
            'car_id' => 84,
            'hospital_checked_out_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $txMajor2 = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 161,
            'hospital_id' => 11,
            'factory_id' => 4,
            'car_id' => 84,
            'hospital_checked_out_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $txOther = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 161,
            'hospital_id' => 11,
            'factory_id' => 4,
            'car_id' => 99,
            'hospital_checked_out_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction_dtl')->insert([
            [
                'transaction_id' => $txMajor,
                'tank_weight' => 0,
                'waste_weight' => 480.0,
                'tank_waste_weight' => 480.0,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'transaction_id' => $txOther,
                'tank_weight' => 10,
                'waste_weight' => 999.0,
                'tank_waste_weight' => 1009.0,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $user = User::query()->find(161);
        // First row is the minority car — summary must still prefer majority (84) and ignore 999 kg.
        $rows = [
            (object) ['id' => $txOther, 'car_id' => 99, 'car_no' => '99-0001', 'status' => 'en_route_factory'],
            (object) ['id' => $txMajor, 'car_id' => 84, 'car_no' => '84-5893', 'status' => 'en_route_factory'],
            (object) ['id' => $txMajor2, 'car_id' => 84, 'car_no' => '84-5893', 'status' => 'en_route_factory'],
        ];

        $summary = app(MobileOpenTransactionListQuery::class)->buildTruckLoadSummaryForUser($user, $rows);

        $this->assertSame(84, $summary['car_id']);
        $this->assertSame('84-5893', $summary['car_no']);
        $this->assertSame(480.0, $summary['waste_weight_kg']);
        $this->assertSame(0.0, $summary['tank_weight_kg']);

        $preferOther = app(MobileOpenTransactionListQuery::class)
            ->buildTruckLoadSummaryForUser($user, $rows, 99);
        $this->assertSame(99, $preferOther['car_id']);
        $this->assertSame(999.0, $preferOther['waste_weight_kg']);
    }

    public function test_fetch_factory_rows_for_user_filters_driver_checkout_and_open_only(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('fetchFactoryRowsForUser uses MySQL JSON/GROUP_CONCAT syntax');
        }

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $now = now();

        DB::table('tb_user')->insert([
            ['id' => 160, 'email' => 'a@test', 'password' => 'x', 'uname' => 'a', 'full_name' => 'A', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 161, 'email' => 'b@test', 'password' => 'x', 'uname' => 'b', 'full_name' => 'B', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('tb_hospital')->insert([
            'id' => 10,
            'hospital_name' => 'รพ.ทดสอบ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_factory')->insert([
            'id' => 3,
            'shot_name' => 'โรงเผา',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_car')->insert([
            'id' => 5,
            'car_no' => 'กข-9999',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $eligibleId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 160,
            'hospital_id' => 10,
            'factory_id' => 3,
            'car_id' => 5,
            'hospital_checked_out_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction')->insert([
            [
                'inactive' => 0,
                'doc_date' => $today,
                'driver_id' => 161,
                'hospital_id' => 10,
                'factory_id' => 3,
                'car_id' => 5,
                'hospital_checked_out_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'inactive' => 0,
                'doc_date' => $today,
                'driver_id' => 160,
                'hospital_id' => 10,
                'factory_id' => 3,
                'car_id' => 5,
                'checked_in_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'inactive' => 0,
                'doc_date' => $today,
                'driver_id' => 160,
                'hospital_id' => 10,
                'factory_id' => 3,
                'car_id' => 5,
                'hospital_checked_out_at' => $now,
                'completed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'inactive' => 0,
                'doc_date' => $yesterday,
                'driver_id' => 160,
                'hospital_id' => 10,
                'factory_id' => 3,
                'car_id' => 5,
                'hospital_checked_out_at' => $now->copy()->subDay(),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $userA = User::query()->find(160);
        $rows = app(MobileOpenTransactionListQuery::class)->fetchFactoryRowsForUser($userA);
        $ids = array_map(static fn ($r) => (int) $r->id, $rows);

        $this->assertContains($eligibleId, $ids);
        $this->assertContains(
            (int) DB::table('tb_transaction')->where('driver_id', 160)->whereDate('doc_date', $yesterday)->value('id'),
            $ids,
        );
        $this->assertNotContains(
            (int) DB::table('tb_transaction')->where('driver_id', 161)->value('id'),
            $ids,
        );
        $this->assertNotContains(
            (int) DB::table('tb_transaction')->where('driver_id', 160)->whereNull('hospital_checked_out_at')->value('id'),
            $ids,
        );
        $this->assertNotContains(
            (int) DB::table('tb_transaction')->where('driver_id', 160)->whereNotNull('completed_at')->value('id'),
            $ids,
        );

        foreach ($rows as $row) {
            $this->assertSame('en_route_factory', $row->status);
        }
    }
}
