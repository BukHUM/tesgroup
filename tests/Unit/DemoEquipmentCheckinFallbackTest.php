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
            $table->string('equipment_kind', 20)->nullable();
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
        // อ่านแถวกลับไม่ได้ (sqlite ไม่มี DATE_FORMAT) ต้องยังส่งรายการให้แอปเสมอ
        $this->assertSame('true', (string) ($payload['fnsuccess'] ?? ''), json_encode($payload));
        $this->assertCount(1, $payload['checkin'] ?? [], json_encode($payload));
        $this->assertSame('inverter', $payload['checkin'][0]['data_type'] ?? null);
        $this->assertSame((string) $equipId, (string) ($payload['checkin'][0]['user_id'] ?? ''));
        $this->assertSame(
            1,
            (int) DB::table('tb_checkin')
                ->where('checkin_type', 'other')
                ->where('user_id', $equipId)
                ->where('update_by', $userId)
                ->count(),
            json_encode($payload),
        );
        $this->assertSame(
            'inverter',
            DB::table('tb_checkin')
                ->where('user_id', $equipId)
                ->where('update_by', $userId)
                ->value('equipment_kind'),
        );
    }

    public function test_demo_equip_scan_allows_scale_and_inverter_with_same_numeric_id(): void
    {
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_demo_mode_enabled',
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userId = DB::table('tb_user')->insertGetId([
            'full_name' => 'Demo Driver',
            'uname' => 'demo.driver2',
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

        // Force same PK across tables — previously collided when demo_fallback dropped table/kind.
        DB::table('tb_inverters')->insert([
            'id' => 7,
            'qr_code' => 'INV-7',
            'brand' => 'Delta',
            'model' => 'MS300',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_scales')->insert([
            'id' => 7,
            'qr_code' => 'SCA-7',
            'brand' => 'Tanita',
            'model' => 'HD-351',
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

        foreach (['QR-DEMO-1', 'QR-DEMO-2'] as $qr) {
            $request = Request::create('/api/checkin', 'POST', [
                'qrcode' => $qr,
                'factory_id' => $factoryId,
                'latitude' => '13.7',
                'longitude' => '100.5',
                'chk_address' => 'demo',
                'checkin_mode' => 'equip',
            ]);
            $request->setUserResolver(fn () => $user);
            $payload = app(UserController::class)->checkInQrCode($request)->getData(true);
            $this->assertStringNotContainsString('ทีมอื่น', (string) ($payload['message'] ?? ''));
            $this->assertStringNotContainsString(
                'สแกนในงานนี้แล้ว',
                (string) ($payload['message'] ?? ''),
                json_encode($payload),
            );
        }

        $rows = DB::table('tb_checkin')
            ->where('checkin_type', 'other')
            ->where('user_id', 7)
            ->where('update_by', $userId)
            ->where('shift_direction', 'in')
            ->orderBy('id')
            ->get(['equipment_kind', 'note']);

        $this->assertCount(2, $rows, json_encode($rows));
        $kinds = $rows->pluck('equipment_kind')->sort()->values()->all();
        $this->assertSame(['inverter', 'scale'], $kinds);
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

    public function test_demo_pick_follows_qr_prefix_kind(): void
    {
        foreach ([
            ['tb_inverters', 'INV-X'],
            ['tb_printers', 'PRT-X'],
            ['tb_scales', 'SCA-X'],
        ] as [$table, $qr]) {
            DB::table($table)->insert([
                'qr_code' => $qr,
                'brand' => 'A',
                'model' => 'B',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $resolver = app(MobileEquipmentQrResolver::class);
        foreach ([
            'INV-DEMO0001' => 'tb_inverters',
            'SCA-DEMO0001' => 'tb_scales',
            'PRT-DEMO0001' => 'tb_printers',
        ] as $qr => $expectedTable) {
            $this->assertSame($expectedTable, $resolver->equipmentTableFromQrPrefix($qr));
            $picked = $resolver->pickActiveAvailableForDemo(
                0,
                $resolver->equipmentTableFromQrPrefix($qr),
            );
            $this->assertNotNull($picked);
            $this->assertSame($expectedTable, $picked['table'], $qr);
        }

        $this->assertNull($resolver->equipmentTableFromQrPrefix('04-0000001'));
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
