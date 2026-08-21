<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileEndDayCheckoutService;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileEndDayCheckoutServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_checkin');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_app_settings');

        \App\Support\SchemaCache::reset();

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('checkin_type', 20)->default('emp');
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->string('note')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 11, 7)->nullable();
            $table->string('location', 255)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->timestamp('last_mobile_checkin_at')->nullable();
            $table->timestamp('last_mobile_checkout_at')->nullable();
            $table->string('last_mobile_scan_status', 32)->nullable();
            $table->decimal('last_mobile_latitude', 10, 7)->nullable();
            $table->decimal('last_mobile_longitude', 11, 7)->nullable();
            $table->string('last_mobile_location', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        DB::table('tb_user')->insert(['id' => 518, 'full_name' => 'คนขับ', 'uname' => 'TESM518']);
        DB::table('tb_car')->insert(['id' => 26, 'car_no' => '51-5030', 'created_at' => now(), 'updated_at' => now()]);

        $now = now();
        DB::table('tb_checkin')->insert([
            [
                'user_id' => 518,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => 100,
                'factory_id' => 1,
                'inactive' => 0,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => 26,
                'checkin_type' => 'car',
                'shift_direction' => 'in',
                'update_by' => 100,
                'factory_id' => 1,
                'inactive' => 0,
                'checkin_datetime' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function test_end_day_auto_checkout_all_pending(): void
    {
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_require_equipment_return_before_end_day',
            'value' => '0',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = app(MobileEndDayCheckoutService::class);
        $result = $service->executeEndDay(100, 13.72, 100.52, 'กรุงเทพ');

        $this->assertSame(2, $result['checked_out_count']);
        $this->assertTrue($result['team_checkout_complete']);

        $outCount = DB::table('tb_checkin')->where('shift_direction', 'out')->count();
        $this->assertSame(2, $outCount);

        $car = DB::table('tb_car')->where('id', 26)->first();
        $this->assertNotNull($car->last_mobile_checkout_at);
        $this->assertEqualsWithDelta(13.72, (float) $car->last_mobile_latitude, 0.001);
    }

    public function test_end_day_works_even_when_equipment_return_setting_on(): void
    {
        DB::table('tb_app_settings')->insert([
            'key' => 'mobile_require_equipment_return_before_end_day',
            'value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = app(MobileEndDayCheckoutService::class);
        $status = $service->statusForDriver(100);

        $this->assertFalse($status['require_equipment_return_scan']);
        $this->assertTrue($status['can_end_day']);
        $this->assertSame(1, $status['pending_equipment_count']);

        $result = $service->executeEndDay(100, 13.7, 100.5, 'test');
        $this->assertSame(2, $result['checked_out_count']);
    }

    public function test_record_checkin_scan_location_updates_car_master(): void
    {
        $service = app(MobileEndDayCheckoutService::class);
        $service->recordCheckinScanLocation('car', 26, 13.81, 100.55, 'ปทุมธานี');

        $car = DB::table('tb_car')->where('id', 26)->first();
        $this->assertNotNull($car->last_mobile_checkin_at);
        $this->assertSame('checkin', $car->last_mobile_scan_status);
        $this->assertEqualsWithDelta(13.81, (float) $car->last_mobile_latitude, 0.001);
        $this->assertSame('ปทุมธานี', $car->last_mobile_location);
    }

    public function test_pending_includes_entities_rechecked_in_after_same_day_checkout(): void
    {
        $driverId = 100;
        $carId = 26;

        DB::table('tb_checkin')->where('update_by', $driverId)->delete();

        $morning = now()->setTime(7, 30);
        $noonOut = now()->setTime(12, 0);
        $afternoonIn = now()->setTime(13, 30);

        DB::table('tb_checkin')->insert([
            [
                'user_id' => $driverId,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => $driverId,
                'inactive' => 0,
                'checkin_datetime' => $morning,
                'created_at' => $morning,
                'updated_at' => $morning,
            ],
            [
                'user_id' => $carId,
                'checkin_type' => 'car',
                'shift_direction' => 'in',
                'update_by' => $driverId,
                'inactive' => 0,
                'checkin_datetime' => $morning,
                'created_at' => $morning,
                'updated_at' => $morning,
            ],
            [
                'user_id' => $driverId,
                'checkin_type' => 'emp',
                'shift_direction' => 'out',
                'update_by' => $driverId,
                'inactive' => 0,
                'checkin_datetime' => $noonOut,
                'created_at' => $noonOut,
                'updated_at' => $noonOut,
            ],
            [
                'user_id' => $carId,
                'checkin_type' => 'car',
                'shift_direction' => 'out',
                'update_by' => $driverId,
                'inactive' => 0,
                'checkin_datetime' => $noonOut,
                'created_at' => $noonOut,
                'updated_at' => $noonOut,
            ],
            [
                'user_id' => $driverId,
                'checkin_type' => 'emp',
                'shift_direction' => 'in',
                'update_by' => $driverId,
                'inactive' => 0,
                'checkin_datetime' => $afternoonIn,
                'created_at' => $afternoonIn,
                'updated_at' => $afternoonIn,
            ],
            [
                'user_id' => $carId,
                'checkin_type' => 'car',
                'shift_direction' => 'in',
                'update_by' => $driverId,
                'inactive' => 0,
                'checkin_datetime' => $afternoonIn,
                'created_at' => $afternoonIn,
                'updated_at' => $afternoonIn,
            ],
        ]);

        $pending = app(MobileEndDayCheckoutService::class)->pendingShiftEntities($driverId);
        $types = $pending->pluck('checkin_type')->sort()->values()->all();

        $this->assertSame(['car', 'emp'], $types);
        $this->assertTrue(
            $pending->contains(fn (array $row) => $row['checkin_type'] === 'car' && (int) $row['user_id'] === $carId)
        );
    }
}
