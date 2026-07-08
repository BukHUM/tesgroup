<?php

namespace Tests\Unit;

use App\Models\ParentZone;
use App\Models\Printer;
use App\Services\EquipmentWorkRouteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class EquipmentWorkRouteServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
    }

    public function test_validated_route_zone_ids_accepts_active_work_routes(): void
    {
        $regionId = $this->seedRegion('ภาคกลาง');
        $routeId = $this->seedRoute($regionId, 'นครปฐม', '08');

        $service = app(EquipmentWorkRouteService::class);
        $ids = $service->validatedRouteZoneIds(new Request([
            'route_zone_ids' => [(string) $routeId],
        ]));

        $this->assertSame([$routeId], $ids);
    }

    public function test_validated_route_zone_ids_allows_empty_selection(): void
    {
        $service = app(EquipmentWorkRouteService::class);

        $this->assertSame([], $service->validatedRouteZoneIds(new Request()));
        $this->assertSame([], $service->validatedRouteZoneIds(new Request(['route_zone_ids' => []])));
    }

    public function test_apply_route_filter_matches_parent_zone_pivot(): void
    {
        $regionId = $this->seedRegion('ภาคกลาง');
        $routeId = $this->seedRoute($regionId, 'นครปฐม', '08');

        $matchedId = DB::table('tb_printers')->insertGetId([
            'brand' => 'hp',
            'model' => 'LaserJet',
            'serial_number' => 'SN-001',
            'printer_type' => 'laser',
            'status' => 'active',
            'qr_code' => 'PRN-001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_printer_parent_zone')->insert([
            'printer_id' => $matchedId,
            'parent_zone_id' => $routeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tb_printers')->insert([
            'brand' => 'canon',
            'model' => 'LBP',
            'serial_number' => 'SN-002',
            'printer_type' => 'laser',
            'status' => 'active',
            'qr_code' => 'PRN-002',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $query = Printer::query();
        app(EquipmentWorkRouteService::class)->applyRouteFilter($query, $routeId);

        $this->assertSame([$matchedId], $query->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    private function createSchema(): void
    {
        foreach (['tb_printer_parent_zone', 'tb_printers', 'tb_hospital', 'tb_parent_zone'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->boolean('applies_all_regions')->default(false);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_printers', function (Blueprint $table) {
            $table->id();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->unique();
            $table->string('printer_type')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('status')->default('active');
            $table->string('qr_code')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_printer_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('printer_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
            $table->unique(['printer_id', 'parent_zone_id']);
        });
    }

    private function seedRegion(string $name): int
    {
        return (int) DB::table('tb_parent_zone')->insertGetId([
            'parent_id' => null,
            'parent_zone_name' => $name,
            'inactive' => 0,
            'applies_all_regions' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function seedRoute(int $regionId, string $name, string $code): int
    {
        return (int) DB::table('tb_parent_zone')->insertGetId([
            'parent_id' => $regionId,
            'parent_zone_name' => $name,
            'parent_zone_code' => $code,
            'inactive' => 0,
            'applies_all_regions' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
