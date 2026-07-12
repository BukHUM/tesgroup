<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\UserController;
use App\Models\User;
use App\Services\Mobile\MobileEquipmentQrResolver;
use App\Services\Mobile\MobileMutationGuard;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Services\Mobile\MobileStartWorkFactoryService;
use App\Support\CheckinTimeColumns;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class DemoEquipmentCheckinFallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_checkin');
        Schema::dropIfExists('tb_inverters');
        Schema::dropIfExists('tb_printers');
        Schema::dropIfExists('tb_scales');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_department');
        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedBigInteger('user_level')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedTinyInteger('mobile_training_mode')->default(0);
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

        Schema::create('tb_printers', function (Blueprint $table) {
            $table->id();
            $table->string('qr_code')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('tb_scales', function (Blueprint $table) {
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
            $table->string('note')->nullable();
            $table->string('location')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamp('checkin_time')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        SchemaCache::reset();
    }

    public function test_demo_equip_scan_accepts_unknown_qr_via_random_active_equipment(): void
    {
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_demo_mode_enabled',
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userId = DB::table('tb_user')->insertGetId([
            'full_name' => 'Demo Driver',
            'uname' => 'demo.driver',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $factoryId = DB::table('tb_factory')->insertGetId([
            'full_name' => 'Factory A',
            'inactive' => 0,
            'latitude' => 13.7,
            'longitude' => 100.5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $equipId = DB::table('tb_inverters')->insertGetId([
            'qr_code' => 'REAL-UPS-001',
            'brand' => 'DemoBrand',
            'model' => 'X1',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::query()->findOrFail($userId);

        $this->mockFactoryGates($factoryId);

        $remote = Mockery::mock(MobileRemoteConfigService::class)->makePartial();
        $remote->shouldReceive('effectiveDemoForUser')->andReturn(true);
        $remote->shouldReceive('isDemoModeEnabled')->andReturn(true);
        $remote->shouldReceive('allowOutsideFactoryCheckinForUser')->andReturn(true);
        $this->app->instance(MobileRemoteConfigService::class, $remote);

        $request = Request::create('/api/checkin', 'POST', [
            'qrcode' => 'ANY-RANDOM-QR-999',
            'factory_id' => $factoryId,
            'latitude' => '13.7',
            'longitude' => '100.5',
            'chk_address' => 'demo',
            'checkin_mode' => 'equip',
        ]);
        $request->setUserResolver(fn () => $user);

        $response = app(UserController::class)->checkInQrCode($request);
        $payload = $response->getData(true);

        // Insert สำเร็จแล้ว — response อาจ fail บน sqlite (DATE_FORMAT) แต่ต้องไม่ใช่「ไม่พบรหัส QR」
        $this->assertStringNotContainsString(
            'ไม่พบรหัส QR ในระบบ',
            (string) ($payload['message'] ?? ''),
        );
        $this->assertSame(
            1,
            (int) DB::table('tb_checkin')
                ->where('checkin_type', 'other')
                ->where('user_id', $equipId)
                ->where('update_by', $userId)
                ->count(),
            json_encode($payload),
        );
    }

    public function test_pick_active_for_demo_returns_equipment(): void
    {
        DB::table('tb_scales')->insert([
            'qr_code' => 'SCALE-1',
            'brand' => 'A',
            'model' => 'B',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $picked = app(MobileEquipmentQrResolver::class)->pickActiveAvailableForDemo(0);
        $this->assertNotNull($picked);
        $this->assertSame('tb_scales', $picked['table']);
    }

    private function mockFactoryGates(int $factoryId): void
    {
        $this->mock(MobileStartWorkFactoryService::class, function ($mock) use ($factoryId): void {
            $mock->shouldReceive('factoryAllowedForUser')->andReturn(true);
        });

        $this->mock(MobileMutationGuard::class, function ($mock): void {
            $mock->shouldReceive('factoryStartCheckInProximityAlert')->andReturn(null);
            $mock->shouldReceive('validateFactoryStartCheckIn')->andReturn(null);
        });
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
