<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileFirstWeightService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileFirstWeightLookupTest extends TestCase
{
    public function test_list_routes_for_picker_returns_array(): void
    {
        if (! Schema::hasTable('tb_parent_zone')) {
            $this->markTestSkipped('tb_parent_zone not available in test database');
        }

        $rows = app(MobileFirstWeightService::class)->listRoutesForPicker();

        $this->assertIsArray($rows);
        if ($rows !== []) {
            $this->assertArrayHasKey('id', $rows[0]);
            $this->assertArrayHasKey('hospital_name', $rows[0]);
        }
    }

    public function test_lookup_tank_returns_null_for_empty_qrcode(): void
    {
        $this->assertNull(app(MobileFirstWeightService::class)->lookupTank(''));
    }

    public function test_list_for_route_without_hospital_filters_by_onsite(): void
    {
        $rows = app(MobileFirstWeightService::class)->listHospitalsForRoute(0);

        $this->assertSame([], $rows);
    }

    public function test_list_all_hospitals_for_picker_returns_array(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            $this->markTestSkipped('tb_hospital not available in test database');
        }

        $rows = app(MobileFirstWeightService::class)->listAllHospitalsForPicker();

        $this->assertIsArray($rows);
        if ($rows !== []) {
            $this->assertArrayHasKey('hospital_name', $rows[0]);
        }
    }

    public function test_is_valid_onsite_allows_unbound_marker(): void
    {
        $service = app(MobileFirstWeightService::class);

        $this->assertFalse($service->isValidOnsite(''));
        $this->assertTrue($service->isValidOnsite(MobileFirstWeightService::ONSITE_UNBOUND));
        $this->assertTrue($service->isValidOnsite('42'));
        $this->assertTrue($service->isUnboundOnsite(MobileFirstWeightService::ONSITE_UNBOUND));
        $this->assertFalse($service->isUnboundOnsite('42'));
    }

    public function test_lookup_tank_resolves_material_and_color_option_names(): void
    {
        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_tank_option');

        Schema::create('tb_tank_option', function (Blueprint $table) {
            $table->id();
            $table->string('option_type', 20);
            $table->string('name', 100);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('qrcode', 50);
            $table->string('tank_code', 50)->nullable();
            $table->string('tank_name')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->unsignedBigInteger('material_option_id')->nullable();
            $table->unsignedBigInteger('color_option_id')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('location_note')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        DB::table('tb_tank_option')->insert([
            ['id' => 1, 'option_type' => 'material', 'name' => 'สแตนเลส', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 9, 'option_type' => 'color', 'name' => 'เหลือง', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('tb_tank_qrcde')->insert([
            'qrcode' => 'QR-TEST-001',
            'tank_code' => 'T001',
            'tank_name' => 'ถังทดสอบ',
            'tank_weight' => 12.5,
            'material_option_id' => 1,
            'color_option_id' => 9,
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        SchemaCache::reset();

        $row = app(MobileFirstWeightService::class)->lookupTank('QR-TEST-001');

        $this->assertNotNull($row);
        $this->assertSame('สแตนเลส', $row['material']);
        $this->assertSame('เหลือง', $row['color']);
    }
}
