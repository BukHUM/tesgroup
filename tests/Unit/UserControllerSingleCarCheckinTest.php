<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\UserController;
use App\Support\CheckinTimeColumns;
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
        Schema::dropIfExists('tb_car');

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('checkin_type', 20)->default('emp');
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->string('note')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamps();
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

    private function seedActiveCarCheckin(int $driverId, int $carId): void
    {
        $now = now();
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
