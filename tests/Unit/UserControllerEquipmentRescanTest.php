<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\UserController;
use App\Models\User;
use App\Services\Mobile\MobileMutationGuard;
use App\Services\Mobile\MobileStartWorkFactoryService;
use App\Support\CheckinTimeColumns;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class UserControllerEquipmentRescanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_checkin');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_inverters');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_department');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedBigInteger('user_level')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('tb_inverters', function (Blueprint $table) {
            $table->id();
            $table->string('qr_code')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->string('qrcode')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_department', function (Blueprint $table) {
            $table->unsignedBigInteger('dep_id')->primary();
            $table->string('dep_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('checkin_type', 20);
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->string('location')->nullable();
            $table->string('note')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->date('doc_date')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
        });

        DB::table('tb_factory')->insert([
            'id' => 1,
            'full_name' => 'Factory A',
            'inactive' => 0,
            'latitude' => 13.7,
            'longitude' => 100.5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_user')->insert([
            'id' => 288,
            'full_name' => 'Driver Test',
            'uname' => 'drv288',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_inverters')->insert([
            'id' => 24,
            'qr_code' => 'INV-SEED0024',
            'brand' => 'siemens',
            'model' => 'G120C',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_car')->insert([
            [
                'id' => 101,
                'car_no' => '50-9562',
                'qrcode' => 'CAR-QR-101',
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 102,
                'car_no' => '51-0002',
                'qrcode' => 'CAR-QR-102',
                'inactive' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->mock(MobileStartWorkFactoryService::class, function ($mock): void {
            $mock->shouldReceive('factoryAllowedForUser')->andReturn(true);
        });

        $this->mock(MobileMutationGuard::class, function ($mock): void {
            $mock->shouldReceive('validateFactoryStartCheckIn')->andReturn(null);
            $mock->shouldReceive('factoryStartCheckInProximityAlert')->andReturn(null);
        });

        SchemaCache::reset();
    }

    public function test_same_driver_equipment_rescan_returns_already_checked_in_payload(): void
    {
        $this->seedEquipmentCheckin(driverId: 288, equipmentId: 24);

        $controller = app(UserController::class);
        $request = Request::create('/api/checkin', 'POST', [
            'qrcode' => 'INV-SEED0024',
            'factory_id' => 1,
            'latitude' => '13.6174967',
            'longitude' => '100.4931362',
            'checkin_mode' => 'equip',
        ]);
        $request->setUserResolver(fn () => User::query()->find(288));

        $payload = $controller->checkInQrCode($request)->getData(true);

        $this->assertSame('true', $payload['fnsuccess']);
        $this->assertTrue($payload['already_checked_in'] ?? false);
        $this->assertCount(1, $payload['checkin']);
        $this->assertSame('inverter', $payload['checkin'][0]['data_type']);
        $this->assertSame('24', $payload['checkin'][0]['user_id']);
        $this->assertStringContainsString('อยู่ในรายการของคุณแล้ว', (string) ($payload['message'] ?? ''));
        $this->assertSame(1, DB::table('tb_checkin')->count());
    }

    public function test_other_team_equipment_scan_still_blocked_without_checkin_payload(): void
    {
        DB::table('tb_user')->insert([
            'id' => 999,
            'full_name' => 'Other Driver',
            'uname' => 'drv999',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seedEquipmentCheckin(driverId: 999, equipmentId: 24);

        $controller = app(UserController::class);
        $request = Request::create('/api/checkin', 'POST', [
            'qrcode' => 'INV-SEED0024',
            'factory_id' => 1,
            'latitude' => '13.6174967',
            'longitude' => '100.4931362',
            'checkin_mode' => 'equip',
        ]);
        $request->setUserResolver(fn () => User::query()->find(288));

        $payload = $controller->checkInQrCode($request)->getData(true);

        $this->assertSame('false', $payload['fnsuccess']);
        $this->assertFalse($payload['already_checked_in'] ?? false);
        $this->assertSame([], $payload['checkin']);
        $this->assertStringContainsString('ทีมอื่น', (string) ($payload['message'] ?? ''));
    }

    public function test_next_trip_scan_records_new_checkin_when_pending_row_kind_mismatches(): void
    {
        // เที่ยวก่อนถืออุปกรณ์ค้างโดยคนขับคนเดิม แต่ note ไม่บอกชนิด — จับคู่แถวค้างไม่ได้
        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => 24,
            'checkin_type' => 'other',
            'shift_direction' => 'in',
            'update_by' => 288,
            'factory_id' => 1,
            'note' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], now()));

        $controller = app(UserController::class);
        $request = Request::create('/api/checkin', 'POST', [
            'qrcode' => 'INV-SEED0024',
            'factory_id' => 1,
            'latitude' => '13.6174967',
            'longitude' => '100.4931362',
            'checkin_mode' => 'equip',
        ]);
        $request->setUserResolver(fn () => User::query()->find(288));

        $payload = $controller->checkInQrCode($request)->getData(true);

        $this->assertSame('true', $payload['fnsuccess']);
        $this->assertNotSame([], $payload['checkin']);
        $this->assertSame(2, DB::table('tb_checkin')->count());
    }

    public function test_next_trip_can_scan_another_car_after_hospital_checkout(): void
    {
        $driverId = 288;
        $morning = now()->startOfDay()->setTime(8, 0);
        $hospitalCheckout = now()->startOfDay()->setTime(10, 0);

        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => 101,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'factory_id' => 1,
            'created_at' => $morning,
            'updated_at' => $morning,
        ], $morning));
        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'driver_id' => $driverId,
            'doc_date' => now()->toDateString(),
            'hospital_checked_out_at' => $hospitalCheckout,
        ]);

        $request = Request::create('/api/checkin', 'POST', [
            'qrcode' => 'CAR-QR-102',
            'factory_id' => 1,
            'latitude' => '13.6174967',
            'longitude' => '100.4931362',
        ]);
        $request->setUserResolver(fn () => User::query()->find($driverId));

        $payload = app(UserController::class)->checkInQrCode($request)->getData(true);

        $this->assertSame('true', $payload['fnsuccess']);
        $this->assertSame('car', $payload['checkin'][0]['data_type']);
        $this->assertSame('102', $payload['checkin'][0]['user_id']);
        $this->assertSame(1, DB::table('tb_checkin')
            ->where('user_id', 101)
            ->where('shift_direction', 'out')
            ->count());
        $this->assertSame(1, DB::table('tb_checkin')
            ->where('user_id', 102)
            ->where('shift_direction', 'in')
            ->count());
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function seedEquipmentCheckin(int $driverId, int $equipmentId): void
    {
        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => $equipmentId,
            'checkin_type' => 'other',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'factory_id' => 1,
            'note' => 'UPS/อินเวอร์เตอร์ siemens G120C INV-SEED0024',
            'created_at' => now(),
            'updated_at' => now(),
        ], now()));
    }
}
