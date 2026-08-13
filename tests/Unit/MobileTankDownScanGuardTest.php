<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTankDownScanGuard;
use App\Services\Mobile\MobileTankNoScanService;
use App\Services\Mobile\MobileTankQrResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTankDownScanGuardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('tb_tank_no_scan');
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_transaction_dtl');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_car');

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->unsignedBigInteger('hospital_id')->nullable();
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
            $table->string('onsite')->nullable();
            $table->unsignedBigInteger('fac_id')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function test_down_scan_guard_blocks_duplicate_hos_scan(): void
    {
        $tankId = $this->seedTank('GUARD-TEST-001');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-001',
            'tn_id' => 1001,
            'dt_group' => 'hos',
            'group_id' => 1,
            'tank_weight' => 12.5,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $msg = app(MobileTankDownScanGuard::class)->assertQrAvailableForDownScan(
            $tankId,
            'GUARD-TEST-001',
            2002,
        );

        $this->assertNotNull($msg);
        $this->assertStringContainsString('สแกนลงแล้ว', $msg);
        $this->assertStringContainsString('ไม่สามารถสแกนซ้ำได้', $msg);
    }

    public function test_tank_no_scan_save_rejects_duplicate_down_scan(): void
    {
        $tankId = $this->seedTank('GUARD-TEST-002');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-002',
            'tn_id' => 3001,
            'dt_group' => 'car',
            'group_id' => 10,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-002',
            'tn_id' => 3001,
            'dt_group' => 'hos',
            'group_id' => 2,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'GUARD-TEST-002',
            'tn_id' => 3002,
            'dt_group' => 'hos',
            'group_id' => 3,
        ], 1);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('สแกนลงแล้ว', (string) ($result['msg'] ?? ''));
    }

    public function test_car_load_allowed_when_skip_hospital_tank_qr_check_enabled(): void
    {
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_skip_hospital_tank_qr_check',
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tankId = $this->seedTank('GUARD-TEST-SKIP-CAR');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-SKIP-CAR',
            'tn_id' => 4101,
            'dt_group' => 'hos',
            'group_id' => 1,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'GUARD-TEST-SKIP-CAR',
            'tn_id' => 4102,
            'dt_group' => 'car',
            'group_id' => 99,
        ], 1);

        $this->assertTrue($result['ok'] ?? false, (string) ($result['msg'] ?? ''));
    }

    public function test_car_load_guard_skips_hos_placement_when_flag_set(): void
    {
        $tankId = $this->seedTank('GUARD-TEST-SKIP-FLAG');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-SKIP-FLAG',
            'tn_id' => 4201,
            'dt_group' => 'hos',
            'group_id' => 1,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $blocked = app(MobileTankDownScanGuard::class)->assertAvailableForCarLoad(
            $tankId,
            'GUARD-TEST-SKIP-FLAG',
            4202,
            false,
        );
        $this->assertNotNull($blocked);

        $allowed = app(MobileTankDownScanGuard::class)->assertAvailableForCarLoad(
            $tankId,
            'GUARD-TEST-SKIP-FLAG',
            4202,
            true,
        );
        $this->assertNull($allowed);
    }

    public function test_down_scan_guard_blocks_car_scan_when_at_customer(): void
    {
        $tankId = $this->seedTank('GUARD-TEST-003');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-003',
            'tn_id' => 4001,
            'dt_group' => 'hos',
            'group_id' => 1,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'GUARD-TEST-003',
            'tn_id' => 4002,
            'dt_group' => 'car',
            'group_id' => 99,
        ], 1);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('สแกนลงแล้ว', (string) ($result['msg'] ?? ''));
    }

    public function test_fac_scan_releases_tank_for_same_day_car_load(): void
    {
        $tankId = $this->seedTank('GUARD-TEST-FAC');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-FAC',
            'tn_id' => 5001,
            'dt_group' => 'car',
            'group_id' => 10,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $facResult = app(MobileTankNoScanService::class)->save([
            'qr' => 'GUARD-TEST-FAC',
            'tn_id' => 5001,
            'dt_group' => 'fac',
            'group_id' => 20,
        ], 1);

        $this->assertTrue($facResult['ok'] ?? false);

        $carResult = app(MobileTankNoScanService::class)->save([
            'qr' => 'GUARD-TEST-FAC',
            'tn_id' => 5002,
            'dt_group' => 'car',
            'group_id' => 11,
        ], 1);

        $this->assertTrue($carResult['ok'] ?? false);
    }

    public function test_hos_duplicate_allowed_when_skip_hospital_qr_check_enabled(): void
    {
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_skip_hospital_tank_qr_check',
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tankId = $this->seedTank('GUARD-TEST-SKIP-DUP');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-SKIP-DUP',
            'tn_id' => 7001,
            'dt_group' => 'hos',
            'group_id' => 1,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->save([
            'qr' => 'GUARD-TEST-SKIP-DUP',
            'tn_id' => 7001,
            'dt_group' => 'hos',
            'group_id' => 1,
        ], 1);

        $this->assertTrue($result['ok'] ?? false, (string) ($result['msg'] ?? ''));
    }

    public function test_remove_hospital_drop_restores_tank_onto_truck(): void
    {
        $tankId = $this->seedTank('GUARD-TEST-REMOVE');
        $now = now();

        $carId = (int) DB::table('tb_tank_no_scan')->insertGetId([
            'inactive' => 1,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-REMOVE',
            'tn_id' => 8001,
            'dt_group' => 'car',
            'group_id' => 44,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $hosId = (int) DB::table('tb_tank_no_scan')->insertGetId([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-REMOVE',
            'tn_id' => 8001,
            'dt_group' => 'hos',
            'group_id' => 1,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $result = app(MobileTankNoScanService::class)->removeHospitalDrop($hosId, 1);

        $this->assertTrue($result['ok'], $result['msg'] ?? '');
        $this->assertSame(1, (int) DB::table('tb_tank_no_scan')->where('id', $hosId)->value('inactive'));
        $this->assertSame(0, (int) DB::table('tb_tank_no_scan')->where('id', $carId)->value('inactive'));
    }

    public function test_down_scan_guard_allows_fac_scan_when_fac_row_still_active(): void
    {
        $tankId = $this->seedTank('GUARD-TEST-FAC2');
        $now = now();

        DB::table('tb_tank_no_scan')->insert([
            'inactive' => 0,
            'qr_id' => $tankId,
            'qr' => 'GUARD-TEST-FAC2',
            'tn_id' => 6001,
            'dt_group' => 'fac',
            'group_id' => 2,
            'tank_weight' => 10,
            'newscan' => '1',
            'created_at' => $now->copy()->subHour(),
            'updated_at' => $now->copy()->subHour(),
        ]);

        $msg = app(MobileTankDownScanGuard::class)->assertQrAvailableForDownScan(
            $tankId,
            'GUARD-TEST-FAC2',
            6002,
        );

        $this->assertNull($msg);
    }

    private function seedTank(string $qrcode): int
    {
        $existing = app(MobileTankQrResolver::class)->findActiveByQrcode($qrcode);
        if ($existing !== null) {
            return (int) $existing->id;
        }

        $now = now();

        return (int) DB::table('tb_tank_qrcde')->insertGetId([
            'inactive' => 0,
            'qrcode' => $qrcode,
            'tank_code' => $qrcode,
            'tank_weight' => 10,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
