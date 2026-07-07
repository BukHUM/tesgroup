<?php

namespace Tests\Unit;

use App\Models\TankQrcode;
use App\Services\TankBulkCreateService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TankBulkCreateServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_tank_option');

        Schema::create('tb_tank_option', function (Blueprint $table) {
            $table->id();
            $table->string('option_type', 20);
            $table->string('name', 100);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('update_by')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('tank_code', 50)->unique();
            $table->string('tank_name')->default('');
            $table->string('qrcode', 50)->default('');
            $table->decimal('capacity', 10, 2)->default(0);
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->unsignedBigInteger('material_option_id')->nullable();
            $table->unsignedBigInteger('color_option_id')->nullable();
            $table->string('note')->nullable();
            $table->string('location_note')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->unsignedBigInteger('update_by')->default(1);
            $table->timestamps();
        });

        \DB::table('tb_tank_option')->insert([
            'option_type' => 'color',
            'name' => 'เหลือง',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_dry_run_does_not_create_tanks(): void
    {
        $result = app(TankBulkCreateService::class)->run(3, null, null, false, 1);

        $this->assertSame(3, $result['count']);
        $this->assertFalse($result['executed']);
        $this->assertSame([], $result['created_codes']);
        $this->assertSame(0, TankQrcode::query()->count());
        $this->assertNotEmpty($result['next_code_sample']);
    }

    public function test_execute_creates_requested_tanks(): void
    {
        $result = app(TankBulkCreateService::class)->run(2, null, null, true, 99);

        $this->assertTrue($result['executed']);
        $this->assertCount(2, $result['created_codes']);
        $this->assertSame(2, TankQrcode::query()->count());
        $this->assertSame(99, (int) TankQrcode::query()->value('update_by'));
    }

    public function test_hospital_requires_route(): void
    {
        $this->expectException(ValidationException::class);

        app(TankBulkCreateService::class)->run(1, null, 10, false, 1);
    }
}
