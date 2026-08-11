<?php

namespace Tests\Unit;

use App\Models\Car;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Vehicle\VehicleCurrentUsageService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VehicleCurrentUsageServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
    }

    public function test_marks_car_in_use_when_bound_to_today_transaction(): void
    {
        $driver = User::query()->create([
            'uname' => 'DRVUSE1',
            'full_name' => 'คนขับทดสอบ',
            'password' => 'secret',
            'inactive' => 0,
        ]);
        $car = Car::query()->create([
            'car_no' => '1กก 9999',
            'inactive' => 0,
        ]);
        $zone = ParentZone::query()->create([
            'parent_zone_name' => 'นครปฐม',
            'parent_zone_code' => 'สาย 08',
            'parent_id' => 1,
            'inactive' => 0,
        ]);
        $hospital = Hospital::query()->create([
            'hospital_name' => 'รพ.ทดสอบ',
            'inactive' => 0,
        ]);

        Transaction::query()->create([
            'inactive' => 0,
            'doc_date' => now()->toDateString(),
            'ref_no' => 'TN-TEST-1',
            'car_id' => $car->id,
            'driver_id' => $driver->id,
            'route_parent_zone_id' => $zone->id,
            'hospital_id' => $hospital->id,
        ]);

        $map = app(VehicleCurrentUsageService::class)->forCarIds([$car->id]);
        $usage = $map->get($car->id);

        $this->assertNotNull($usage);
        $this->assertSame('in_use', $usage['status']);
        $this->assertSame(1, $usage['transaction_count']);
        $this->assertSame('คนขับทดสอบ', $usage['drivers'][0]['name']);
        $this->assertTrue(collect($usage['routes'])->contains(fn ($r) => str_contains($r, 'นครปฐม')));
        $this->assertContains('รพ.ทดสอบ', $usage['hospitals']);
        $this->assertContains('TN-TEST-1', $usage['refs']);
    }

    public function test_free_when_no_today_binding(): void
    {
        $car = Car::query()->create([
            'car_no' => '1ขข 1111',
            'inactive' => 0,
        ]);

        $map = app(VehicleCurrentUsageService::class)->forCarIds([$car->id]);
        $usage = $map->get($car->id);

        $this->assertSame('free', $usage['status']);
        $this->assertSame(0, $usage['transaction_count']);
    }

    private function ensureSchema(): void
    {
        if (! Schema::hasTable('tb_user')) {
            Schema::create('tb_user', function (Blueprint $table) {
                $table->increments('id');
                $table->string('uname')->nullable();
                $table->string('full_name')->nullable();
                $table->string('password')->nullable();
                $table->tinyInteger('inactive')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_car')) {
            Schema::create('tb_car', function (Blueprint $table) {
                $table->increments('id');
                $table->string('car_no')->nullable();
                $table->tinyInteger('inactive')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_parent_zone')) {
            Schema::create('tb_parent_zone', function (Blueprint $table) {
                $table->increments('id');
                $table->string('parent_zone_name')->nullable();
                $table->string('parent_zone_code')->nullable();
                $table->unsignedInteger('parent_id')->nullable();
                $table->tinyInteger('inactive')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_hospital')) {
            Schema::create('tb_hospital', function (Blueprint $table) {
                $table->increments('id');
                $table->string('hospital_name')->nullable();
                $table->tinyInteger('inactive')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_transaction')) {
            Schema::create('tb_transaction', function (Blueprint $table) {
                $table->increments('id');
                $table->tinyInteger('inactive')->default(0);
                $table->date('doc_date')->nullable();
                $table->string('ref_no')->nullable();
                $table->unsignedInteger('car_id')->nullable();
                $table->unsignedInteger('driver_id')->nullable();
                $table->unsignedInteger('route_parent_zone_id')->nullable();
                $table->unsignedInteger('hospital_id')->nullable();
                $table->timestamps();
            });
        }
    }
}
