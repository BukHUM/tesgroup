<?php

namespace Tests\Unit;

use App\Models\Car;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CarSentinelVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no');
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        DB::table('tb_car')->insert([
            ['id' => 1, 'car_no' => '84-3120', 'inactive' => 0],
            ['id' => 2, 'car_no' => Car::SENTINEL_CAR_NO, 'inactive' => 1],
        ]);
    }

    public function test_excluding_sentinel_omits_system_placeholder_car(): void
    {
        $this->assertSame(2, Car::query()->count());
        $this->assertSame(1, Car::query()->excludingSentinel()->count());
        $this->assertFalse(Car::query()->excludingSentinel()->where('car_no', Car::SENTINEL_CAR_NO)->exists());
    }
}
