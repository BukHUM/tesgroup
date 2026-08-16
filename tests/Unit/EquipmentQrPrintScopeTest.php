<?php

namespace Tests\Unit;

use App\Models\TankQrcode;
use App\Services\EquipmentWorkRouteService;
use App\Support\EquipmentQrPrintScope;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EquipmentQrPrintScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'tb_tank_parent_zone', 'tb_tank_qrcde', 'tb_hospital', 'tb_parent_zone',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('applies_all_regions')->default(false);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('tank_code')->nullable();
            $table->string('qrcode')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_tank_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tank_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });
    }

    public function test_parse_allows_empty_route_and_hospital(): void
    {
        $scope = EquipmentQrPrintScope::parse(Request::create('/tanks/print-qr-pdf', 'GET', []));

        $this->assertNull($scope['route_id']);
        $this->assertNull($scope['hospital_id']);
        $this->assertFalse($scope['unassigned_only']);
    }

    public function test_parse_accepts_unassigned_sentinel(): void
    {
        $scope = EquipmentQrPrintScope::parse(Request::create('/', 'GET', [
            'route_id' => 'unassigned',
        ]));

        $this->assertNull($scope['route_id']);
        $this->assertTrue($scope['unassigned_only']);
    }

    public function test_parse_rejects_unknown_route(): void
    {
        $this->expectException(ValidationException::class);

        EquipmentQrPrintScope::parse(Request::create('/', 'GET', [
            'route_id' => '99999',
        ]));
    }

    public function test_labels_for_all_and_unassigned(): void
    {
        $all = EquipmentQrPrintScope::labels([
            'route_id' => null,
            'hospital_id' => null,
            'unassigned_only' => false,
        ]);
        $this->assertSame('ทุกสายงาน', $all['route_label']);
        $this->assertSame('ทั้งหมด', $all['hospital_label']);

        $unassigned = EquipmentQrPrintScope::labels([
            'route_id' => null,
            'hospital_id' => null,
            'unassigned_only' => true,
        ]);
        $this->assertSame('ยังไม่ผูกสายงาน', $unassigned['route_label']);
    }

    public function test_apply_qr_print_scope_unassigned_and_all(): void
    {
        $now = now();
        DB::table('tb_parent_zone')->insert([
            'id' => 10,
            'parent_zone_name' => 'สายทดสอบ',
            'parent_id' => 1,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('tb_tank_qrcde')->insert([
            ['id' => 1, 'tank_code' => 'BIN-A', 'qrcode' => 'A', 'hospital_id' => null, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'tank_code' => 'BIN-B', 'qrcode' => 'B', 'hospital_id' => null, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('tb_tank_parent_zone')->insert([
            'tank_id' => 2,
            'parent_zone_id' => 10,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $svc = app(EquipmentWorkRouteService::class);

        $all = TankQrcode::query();
        $svc->applyQrPrintScope($all, null, null, false);
        $this->assertSame([1, 2], $all->orderBy('id')->pluck('id')->all());

        $unassigned = TankQrcode::query();
        $svc->applyQrPrintScope($unassigned, null, null, true);
        $this->assertSame([1], $unassigned->orderBy('id')->pluck('id')->all());
    }
}
