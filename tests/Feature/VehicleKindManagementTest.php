<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\VehicleKind;
use App\Models\Car;
use App\Models\Role;
use App\Models\User;
use App\Support\SchemaCache;
use Illuminate\Support\Str;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

final class VehicleKindManagementTest extends TestCase
{
    use SafeRefreshDatabase;

    protected function setUp(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION');
        if (! in_array((string) $connection, ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Vehicle kind DB tests require MySQL (phpunit.mysql.xml).');
        }

        parent::setUp();
        SchemaCache::reset();
    }

    public function test_vehicle_list_filters_by_kind_and_bulk_assigns_kinds(): void
    {
        if (! SchemaCache::hasColumn('tb_car', 'vehicle_kind')) {
            $this->markTestSkipped('vehicle_kind column not migrated');
        }

        $user = $this->makeManager();
        $suffix = Str::random(4);
        $carA = Car::query()->create(['inactive' => 0, 'car_no' => 'KA-'.$suffix, 'vehicle_kind' => VehicleKind::Truck->value]);
        $carB = Car::query()->create(['inactive' => 0, 'car_no' => 'KB-'.$suffix, 'vehicle_kind' => VehicleKind::Truck->value]);
        $trailer = Car::query()->create(['inactive' => 0, 'car_no' => 'KT-'.$suffix, 'vehicle_kind' => VehicleKind::Trailer->value]);

        // หน้ารายการแสดงป้ายประเภทและช่องติ๊กสำหรับกำหนดประเภทหลายคัน
        $list = $this->actingAs($user)->get(route('vehicles.index'));
        $list->assertOk();
        $list->assertSee('รถทั่วไป');
        $list->assertSee('ตัวพ่วง');
        $list->assertSee('name="car_ids[]"', false);
        $list->assertSee('กำหนดประเภทให้ที่เลือก');

        // ตัวกรองตามประเภทรถ
        $onlyTrailers = $this->actingAs($user)->get(route('vehicles.index', ['vehicle_kind' => 'trailer']));
        $onlyTrailers->assertOk();
        $onlyTrailers->assertSee((string) $trailer->car_no);
        $onlyTrailers->assertDontSee((string) $carA->car_no);

        // กำหนดประเภทหลายคันพร้อมกัน
        $bulk = $this->actingAs($user)->post(route('vehicles.bulk-vehicle-kind'), [
            'car_ids' => [$carA->id, $carB->id],
            'vehicle_kind' => VehicleKind::Head->value,
        ]);
        $bulk->assertRedirect();
        $bulk->assertSessionHas('success');
        $this->assertSame(VehicleKind::Head->value, $carA->fresh()->vehicle_kind);
        $this->assertSame(VehicleKind::Head->value, $carB->fresh()->vehicle_kind);
        $this->assertSame(VehicleKind::Trailer->value, $trailer->fresh()->vehicle_kind);

        $heads = $this->actingAs($user)->get(route('vehicles.index', ['vehicle_kind' => 'head']));
        $heads->assertSee((string) $carA->car_no);
        $heads->assertDontSee((string) $trailer->car_no);

        // ประเภทที่ไม่รู้จักต้องบันทึกไม่ได้
        $invalid = $this->actingAs($user)->post(route('vehicles.bulk-vehicle-kind'), [
            'car_ids' => [$carA->id],
            'vehicle_kind' => 'rocket',
        ]);
        $invalid->assertSessionHasErrors('vehicle_kind');
        $this->assertSame(VehicleKind::Head->value, $carA->fresh()->vehicle_kind);

        // ฟอร์มแก้ไขรถรายคันต้องมีตัวเลือกประเภทชุดใหม่
        $edit = $this->actingAs($user)->get(route('vehicles.edit', $carA));
        $edit->assertOk();
        $edit->assertSee('กระบะ');
        $edit->assertSee('หัวพ่วง');
        $edit->assertSee('ตัวพ่วง');
    }

    private function makeManager(): User
    {
        $role = Role::query()->create([
            'name' => 'Vehicle Kind Manager '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['cars' => true],
        ]);
        $user = User::query()->create([
            'uname' => 'kind_mgr_'.Str::random(5),
            'full_name' => 'ผู้จัดการรถทดสอบ',
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }
}
