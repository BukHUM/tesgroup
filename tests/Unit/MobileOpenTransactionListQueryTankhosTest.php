<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileOpenTransactionListQuery;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileOpenTransactionListQueryTankhosTest extends TestCase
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

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->json('collection_schedule')->nullable();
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
            $table->decimal('tank_waste_weight', 10, 2)->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('delete_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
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

    public function test_hospital_list_counts_hos_drop_scans_not_dtl_rows(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_hospital')->insert([
            'id' => 10,
            'hospital_name' => 'รพ.ทดสอบ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_car')->insert([
            'id' => 5,
            'car_no' => 'กข-1234',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $txId = (int) DB::table('tb_transaction')->insertGetId([
            'inactive' => 0,
            'doc_date' => $today,
            'hospital_id' => 10,
            'car_id' => 5,
            'qty' => 0,
            'checked_in_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_no_scan')->insert([
            [
                'qr_id' => 1,
                'qr' => 'BIN-CAR-1',
                'tn_id' => -1,
                'dt_group' => 'car',
                'group_id' => 5,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'qr_id' => 2,
                'qr' => 'BIN-CAR-2',
                'tn_id' => -1,
                'dt_group' => 'car',
                'group_id' => 5,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'qr_id' => 1,
                'qr' => 'BIN-CAR-1',
                'tn_id' => $txId,
                'dt_group' => 'hos',
                'group_id' => 10,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $hosDrop = DB::selectOne(
            'SELECT COUNT(*) AS tank_hos_drop
             FROM tb_tank_no_scan
             WHERE inactive = 0 AND dt_group = ? AND tn_id = ?',
            ['hos', $txId],
        );
        $truckBins = DB::selectOne(
            'SELECT COUNT(*) AS truck_bin_count
             FROM tb_tank_no_scan
             WHERE inactive = 0 AND dt_group = ? AND group_id = ?',
            ['car', 5],
        );

        $this->assertSame(1, (int) ($hosDrop->tank_hos_drop ?? 0));
        $this->assertSame(2, (int) ($truckBins->truck_bin_count ?? 0));

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('fetchHospitalRows uses MySQL JSON/GROUP_CONCAT syntax');
        }

        $rows = app(MobileOpenTransactionListQuery::class)->fetchHospitalRows(null);
        $match = collect($rows)->firstWhere('id', $txId);

        $this->assertNotNull($match);
        $this->assertSame(1, (int) $match->tankhos);
        $this->assertSame(0, (int) ($match->transaction_qty ?? -1));
        $this->assertSame(2, (int) $match->qty);
    }
}
