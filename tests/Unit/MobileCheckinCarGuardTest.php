<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileCheckinCarGuard;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileCheckinCarGuardTest extends TestCase
{
    private MobileCheckinCarGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_transaction');

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date');
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('car_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        $this->guard = app(MobileCheckinCarGuard::class);
    }

    public function test_allows_any_car_when_plan_has_no_car_assigned(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 100,
            'car_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertSame([], $this->guard->assignedCarIdsForDriver(100, $today));
        $this->assertNull($this->guard->validateScan(null, 100, 26));
    }

    public function test_rejects_car_not_in_today_collection_plan(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_car')->insert([
            ['id' => 26, 'car_no' => '51-5030', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 16, 'car_no' => '52-8018', 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 100,
            'car_id' => 26,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $message = $this->guard->validateScan(null, 100, 16);

        $this->assertNotNull($message);
        $this->assertStringContainsString('52-8018', $message);
        $this->assertStringContainsString('51-5030', $message);
        $this->assertStringContainsString('รายการเก็บขน', $message);
    }

    public function test_allows_car_assigned_in_today_collection_plan(): void
    {
        $today = now()->toDateString();
        $now = now();

        DB::table('tb_car')->insert([
            'id' => 26,
            'car_no' => '51-5030',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_transaction')->insert([
            'inactive' => 0,
            'doc_date' => $today,
            'driver_id' => 100,
            'car_id' => 26,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertSame([26], $this->guard->assignedCarIdsForDriver(100, $today));
        $this->assertNull($this->guard->validateScan(null, 100, 26));
    }
}
