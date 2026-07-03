<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTankHospitalGuard;
use App\Services\Mobile\MobileTankNoScanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTankHospitalGuardTest extends TestCase
{
    private MobileTankHospitalGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_tank_no_scan');
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date');
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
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

        $this->guard = app(MobileTankHospitalGuard::class);
    }

    public function test_allows_unlinked_tank_on_truck_load(): void
    {
        $tank = (object) [
            'id' => 1,
            'qrcode' => 'BIN-GENERIC',
            'hospital_id' => null,
        ];

        $this->assertNull($this->guard->assertCanLoadOntoTruck(null, 100, $tank));
    }

    public function test_blocks_hospital_tank_when_driver_has_no_plan_for_that_hospital(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_hospital')->insert([
            ['id' => 10, 'hospital_name' => 'รพ.เอ', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'hospital_name' => 'รพ.บี', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 100,
            'hospital_id' => 20,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tank = (object) [
            'id' => 1,
            'qrcode' => 'red0001',
            'hospital_id' => 10,
        ];

        $message = $this->guard->assertCanLoadOntoTruck(null, 100, $tank);

        $this->assertNotNull($message);
        $this->assertStringContainsString('รพ.เอ', $message);
        $this->assertStringContainsString('ไม่มีแผนเก็บขน', $message);
    }

    public function test_allows_hospital_tank_when_driver_has_plan_for_that_hospital(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_hospital')->insert([
            'id' => 10,
            'hospital_name' => 'รพ.เอ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 100,
            'hospital_id' => 10,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tank = (object) [
            'id' => 1,
            'qrcode' => 'red0001',
            'hospital_id' => 10,
        ];

        $this->assertNull($this->guard->assertCanLoadOntoTruck(null, 100, $tank));
    }

    public function test_rejects_down_scan_at_wrong_hospital(): void
    {
        $now = now();

        DB::table('tb_hospital')->insert([
            ['id' => 10, 'hospital_name' => 'รพ.เอ', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'hospital_name' => 'รพ.บี', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $tank = (object) [
            'id' => 1,
            'qrcode' => 'red0001',
            'hospital_id' => 10,
        ];

        $message = $this->guard->assertMatchesHospitalForDownScan(null, $tank, 20);

        $this->assertNotNull($message);
        $this->assertStringContainsString('รพ.เอ', $message);
        $this->assertStringContainsString('รพ.บี', $message);
    }

    public function test_save_blocks_truck_load_for_hospital_tank_without_plan(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_hospital')->insert([
            'id' => 10,
            'hospital_name' => 'รพ.เอ',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_qrcde')->insert([
            'id' => 55,
            'qrcode' => 'red0001',
            'tank_code' => 'red0001',
            'hospital_id' => 10,
            'tank_weight' => 12.5,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 100,
            'hospital_id' => 99,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'red0001',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 26,
        ], 100);

        $this->assertFalse($result['ok'] ?? true);
        $this->assertStringContainsString('ไม่มีแผนเก็บขน', (string) ($result['msg'] ?? ''));
    }

    public function test_save_blocks_hospital_drop_when_tank_not_on_truck(): void
    {
        $now = now();

        DB::table('tb_tank_qrcde')->insert([
            'id' => 55,
            'qrcode' => 'red0001',
            'tank_code' => 'red0001',
            'hospital_id' => null,
            'tank_weight' => 12.5,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'red0001',
            'tn_id' => 500,
            'dt_group' => 'hos',
            'group_id' => 10,
        ], 100);

        $this->assertFalse($result['ok'] ?? true);
        $this->assertStringContainsString('ไม่อยู่ในรถ', (string) ($result['msg'] ?? ''));
    }
}
