<?php

namespace Tests\Unit;

use App\Services\EquipmentStatusResetService;
use App\Services\Mobile\EquipmentOperationalStatusService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EquipmentStatusResetServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'tb_tank_no_scan',
            'tb_transaction_dtl',
            'tb_transaction',
            'tb_tank_qrcde',
            'tb_checkin',
            'tb_scales',
            'tb_printers',
            'tb_inverters',
            'tb_car',
            'tb_factory',
            'tb_hospital',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->string('qrcode', 50)->nullable();
            $table->string('tank_code', 50)->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_no_scan', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->unsignedBigInteger('qr_id')->default(0);
            $table->string('qr', 50)->nullable();
            $table->string('dt_group', 15)->default('hos');
            $table->unsignedBigInteger('group_id')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction_dtl', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->integer('inactive')->default(0);
            $table->unsignedBigInteger('qr_id')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_scales', function (Blueprint $table) {
            $table->id();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('qr_code')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('tb_printers', function (Blueprint $table) {
            $table->id();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('qr_code')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('tb_inverters', function (Blueprint $table) {
            $table->id();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('qr_code')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->string('car_no')->nullable();
            $table->string('qrcode')->nullable();
            $table->string('last_mobile_scan_status')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->string('checkin_type', 20);
            $table->unsignedBigInteger('user_id')->default(0);
            $table->string('shift_direction', 8)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function test_reset_clears_tank_hospital_and_active_scan(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hosp',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tankId = DB::table('tb_tank_qrcde')->insertGetId([
            'inactive' => 0,
            'qrcode' => 'BIN-TEST-001',
            'tank_code' => 'BIN-TEST-001',
            'hospital_id' => $hospitalId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'BIN-TEST-001',
            'dt_group' => 'hos',
            'group_id' => $hospitalId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $before = app(EquipmentOperationalStatusService::class)->forTank($tankId);
        $this->assertSame(EquipmentOperationalStatusService::STATUS_AT_CUSTOMER, $before['status']);

        $result = app(EquipmentStatusResetService::class)->previewOrExecute(['tank'], true, 10);

        $this->assertSame(1, $result['counts']['tank']);
        $this->assertGreaterThan(0, $result['applied']['tank']);

        $tank = DB::table('tb_tank_qrcde')->where('id', $tankId)->first();
        $this->assertNull($tank->hospital_id);
        $this->assertSame(1, (int) DB::table('tb_tank_no_scan')->where('qr_id', $tankId)->value('inactive'));

        $after = app(EquipmentOperationalStatusService::class)->forTank($tankId);
        $this->assertSame(EquipmentOperationalStatusService::STATUS_AVAILABLE, $after['status']);
    }

    public function test_reset_clears_scale_hospital_assignment(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hosp',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $scaleId = DB::table('tb_scales')->insertGetId([
            'brand' => 'Tanita',
            'model' => 'X1',
            'qr_code' => 'SCL-001',
            'hospital_id' => $hospitalId,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_checkin')->insert([
            'inactive' => 0,
            'checkin_type' => 'other',
            'user_id' => $scaleId,
            'shift_direction' => 'in',
            'update_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = app(EquipmentStatusResetService::class)->previewOrExecute(['scale'], true, 10);

        $this->assertSame(1, $result['counts']['scale']);
        $scale = DB::table('tb_scales')->where('id', $scaleId)->first();
        $this->assertNull($scale->hospital_id);
        $this->assertSame(1, (int) DB::table('tb_checkin')->where('user_id', $scaleId)->value('inactive'));
    }

    public function test_dry_run_does_not_mutate(): void
    {
        $hospitalId = DB::table('tb_hospital')->insertGetId([
            'hospital_name' => 'Test Hosp',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tankId = DB::table('tb_tank_qrcde')->insertGetId([
            'inactive' => 0,
            'qrcode' => 'BIN-DRY',
            'hospital_id' => $hospitalId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = app(EquipmentStatusResetService::class)->previewOrExecute(['tank'], false, 10);

        $this->assertSame(1, $result['counts']['tank']);
        $this->assertSame(0, $result['applied']['tank']);
        $this->assertSame($hospitalId, (int) DB::table('tb_tank_qrcde')->where('id', $tankId)->value('hospital_id'));
    }
}
