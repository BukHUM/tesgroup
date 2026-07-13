<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileAssetWorkRouteGuard;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileAssetWorkRouteGuardTest extends TestCase
{
    private MobileAssetWorkRouteGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_scale_parent_zone');
        Schema::dropIfExists('tb_car_parent_zone');
        Schema::dropIfExists('tb_user_parent_zone');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_scales');
        Schema::dropIfExists('tb_car');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_parent_zone');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_app_settings');

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('uname')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('parent_zone_name')->nullable();
            $table->string('parent_zone_code')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_car_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_scales', function (Blueprint $table) {
            $table->id();
            $table->string('qr_code')->nullable();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_scale_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('scale_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('tb_parent_zone')->insert([
            ['id' => 10, 'parent_zone_name' => 'สาย A', 'parent_zone_code' => 'A', 'parent_id' => 1, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'parent_zone_name' => 'สาย B', 'parent_zone_code' => 'B', 'parent_id' => 1, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->guard = app(MobileAssetWorkRouteGuard::class);
        app(MobileRemoteConfigService::class)->saveFromFormTab([
            'mobile_allow_cross_route_equipment' => '0',
        ], 'field');
    }

    public function test_allows_asset_with_no_route_binding(): void
    {
        $user = $this->makeDriver([10]);
        DB::table('tb_scales')->insert(['id' => 5, 'qr_code' => 'SCA-1', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        $this->assertNull(
            $this->guard->validateUserCanUse($user, MobileAssetWorkRouteGuard::KIND_SCALE, 5, 'SCA-1')
        );
    }

    public function test_allows_when_routes_overlap(): void
    {
        $user = $this->makeDriver([10]);
        DB::table('tb_car')->insert(['id' => 3, 'car_no' => '1กข-1111', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tb_car_parent_zone')->insert([
            'car_id' => 3,
            'parent_zone_id' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertNull(
            $this->guard->validateUserCanUse($user, MobileAssetWorkRouteGuard::KIND_CAR, 3, '1กข-1111')
        );
    }

    public function test_blocks_cross_route_by_default(): void
    {
        $user = $this->makeDriver([10]);
        DB::table('tb_scales')->insert(['id' => 7, 'qr_code' => 'SCA-B', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tb_scale_parent_zone')->insert([
            'scale_id' => 7,
            'parent_zone_id' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $msg = $this->guard->validateUserCanUse($user, MobileAssetWorkRouteGuard::KIND_SCALE, 7, 'SCA-B');

        $this->assertNotNull($msg);
        $this->assertStringContainsString('ข้ามสาย', $msg);
    }

    public function test_uses_hospital_route_when_pivot_empty(): void
    {
        $user = $this->makeDriver([10]);
        DB::table('tb_hospital')->insert([
            'id' => 50,
            'hospital_name' => 'รพ.ทดสอบ',
            'parent_zone_id' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_scales')->insert([
            'id' => 9,
            'qr_code' => 'SCA-HOS',
            'status' => 'active',
            'hospital_id' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $msg = $this->guard->validateUserCanUse($user, MobileAssetWorkRouteGuard::KIND_SCALE, 9, 'SCA-HOS');

        $this->assertNotNull($msg);
        $this->assertStringContainsString('ข้ามสาย', $msg);
    }

    public function test_allow_cross_route_setting_disables_enforcement(): void
    {
        app(MobileRemoteConfigService::class)->saveFromFormTab([
            'mobile_allow_cross_route_equipment' => '1',
        ], 'field');

        $user = $this->makeDriver([10]);
        DB::table('tb_scales')->insert(['id' => 8, 'qr_code' => 'SCA-X', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('tb_scale_parent_zone')->insert([
            'scale_id' => 8,
            'parent_zone_id' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertNull(
            $this->guard->validateUserCanUse($user, MobileAssetWorkRouteGuard::KIND_SCALE, 8, 'SCA-X')
        );
    }

    public function test_kind_from_equipment_table_maps_known_tables(): void
    {
        $this->assertSame(MobileAssetWorkRouteGuard::KIND_SCALE, MobileAssetWorkRouteGuard::kindFromEquipmentTable('tb_scales'));
        $this->assertSame(MobileAssetWorkRouteGuard::KIND_PRINTER, MobileAssetWorkRouteGuard::kindFromEquipmentTable('tb_printers'));
        $this->assertSame(MobileAssetWorkRouteGuard::KIND_INVERTER, MobileAssetWorkRouteGuard::kindFromEquipmentTable('tb_inverters'));
        $this->assertSame(MobileAssetWorkRouteGuard::KIND_TANK, MobileAssetWorkRouteGuard::kindFromEquipmentTable('tb_tank_qrcde'));
        $this->assertSame(MobileAssetWorkRouteGuard::KIND_CAR, MobileAssetWorkRouteGuard::kindFromEquipmentTable('tb_car'));
        $this->assertNull(MobileAssetWorkRouteGuard::kindFromEquipmentTable('unknown'));
    }

    /**
     * @param  list<int>  $routeIds
     */
    private function makeDriver(array $routeIds): User
    {
        $now = now();
        $id = DB::table('tb_user')->insertGetId([
            'full_name' => 'คนขับทดสอบ',
            'uname' => 'drv_route',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($routeIds as $routeId) {
            DB::table('tb_user_parent_zone')->insert([
                'user_id' => $id,
                'parent_zone_id' => $routeId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return User::query()->findOrFail($id);
    }
}
