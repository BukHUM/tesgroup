<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\UserController;
use App\Services\Mobile\MobileEndDayCheckoutService;
use App\Support\CheckinTimeColumns;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class UserControllerSingleCarCheckinTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_checkin');
        Schema::dropIfExists('tb_transaction');
        Schema::dropIfExists('tb_car');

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

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->date('doc_date')->nullable();
            $table->timestamp('hospital_checked_out_at')->nullable();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->string('qrcode')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        DB::table('tb_car')->insert([
            ['id' => 101, 'car_no' => 'กข-101', 'qrcode' => 'CAR-QR-101', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 102, 'car_no' => 'กข-102', 'qrcode' => 'CAR-QR-102', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        SchemaCache::reset();
    }

    public function test_rejects_second_car_while_first_still_active(): void
    {
        $this->seedActiveCarCheckin(driverId: 500, carId: 101);

        $message = $this->invokeValidateSingleActiveCar(500, 102);

        $this->assertNotNull($message);
        $this->assertStringContainsString('รถคันที่สอง', $message);
        $this->assertStringContainsString('กข-101', $message);
    }

    public function test_rejects_duplicate_scan_of_same_car(): void
    {
        $this->seedActiveCarCheckin(driverId: 501, carId: 101);

        $message = $this->invokeValidateSingleActiveCar(501, 101);

        $this->assertNotNull($message);
        $this->assertStringContainsString('เช็คอินในงานนี้แล้ว', $message);
    }

    public function test_allows_new_car_after_previous_checked_out(): void
    {
        $driverId = 502;
        $now = now();

        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => 101,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'factory_id' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $now));
        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => 101,
            'checkin_type' => 'car',
            'shift_direction' => 'out',
            'update_by' => $driverId,
            'factory_id' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $now));

        $message = $this->invokeValidateSingleActiveCar($driverId, 102);

        $this->assertNull($message);
    }

    public function test_releases_previous_trip_car_after_hospital_checkout(): void
    {
        $driverId = 503;
        $morning = now()->startOfDay()->setTime(8, 0);
        $hospitalCheckout = now()->startOfDay()->setTime(10, 0);
        $this->seedActiveCarCheckin($driverId, 101, $morning);
        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'driver_id' => $driverId,
            'doc_date' => now()->toDateString(),
            'hospital_checked_out_at' => $hospitalCheckout,
        ]);

        $released = app(MobileEndDayCheckoutService::class)
            ->releasePreviousTripCars($driverId, 13.7, 100.5, 'ลานจอดรถ');

        $this->assertSame(1, $released);
        $this->assertSame(1, DB::table('tb_checkin')
            ->where('user_id', 101)
            ->where('shift_direction', 'out')
            ->count());
        $this->assertNull($this->invokeValidateSingleActiveCar($driverId, 102));
    }

    public function test_keeps_current_trip_car_locked_after_previous_hospital_checkout(): void
    {
        $driverId = 504;
        $hospitalCheckout = now()->startOfDay()->setTime(10, 0);
        $currentTripCarCheckin = now()->startOfDay()->setTime(11, 0);
        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'driver_id' => $driverId,
            'doc_date' => now()->toDateString(),
            'hospital_checked_out_at' => $hospitalCheckout,
        ]);
        $this->seedActiveCarCheckin($driverId, 101, $currentTripCarCheckin);

        $released = app(MobileEndDayCheckoutService::class)
            ->releasePreviousTripCars($driverId, 13.7, 100.5, 'ลานจอดรถ');

        $this->assertSame(0, $released);
        $this->assertNotNull($this->invokeValidateSingleActiveCar($driverId, 102));
    }

    protected function tearDown(): void
    {
        SchemaCache::reset();
        parent::tearDown();
    }

    private function seedActiveCarCheckin(
        int $driverId,
        int $carId,
        ?\DateTimeInterface $at = null,
    ): void {
        $now = $at ?? now();
        DB::table('tb_checkin')->insert(CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => $carId,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'factory_id' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $now));
    }

    private function invokeValidateSingleActiveCar(int $driverId, int $newCarId): ?string
    {
        $controller = app(UserController::class);
        $method = new ReflectionMethod($controller, 'validateSingleActiveCarCheckin');
        $method->setAccessible(true);

        return $method->invoke($controller, $driverId, $newCarId);
    }
}
