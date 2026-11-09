<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TransferShipmentStatus;
use App\Enums\VehicleKind;
use App\Http\Middleware\EnsureMobileMaintenanceMode;
use App\Http\Middleware\EnsureMobileMenuAccess;
use App\Models\Car;
use App\Models\Factory;
use App\Models\FactoryVisit;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\TransferLoad;
use App\Models\TransferShipment;
use App\Models\User;
use App\Models\WasteType;
use App\Services\Factory\FactoryApprovalService;
use App\Services\Factory\FactoryWeighingService;
use App\Services\Mobile\MobileHomeNextActionSummary;
use App\Services\TransactionCollectionStatusService;
use App\Services\TransactionWriteGuard;
use App\Services\Transfer\TransferHubService;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use App\Support\TransactionDeliveryRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

final class TransferHubFlowTest extends TestCase
{
    use SafeRefreshDatabase;

    protected function setUp(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION');
        if (! in_array((string) $connection, ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Transfer hub DB tests require MySQL (phpunit.mysql.xml).');
        }

        parent::setUp();
        SchemaCache::reset();
    }

    public function test_receive_at_hub_does_not_set_completed_at(): void
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'hub_received_at')) {
            $this->markTestSkipped('transfer hub columns not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction();

        $result = app(TransferHubService::class)->receiveAtHub($tx, (int) $user->id);

        $this->assertTrue($result['ok'], $result['message']);
        $tx->refresh();
        $this->assertNotNull($tx->hub_received_at);
        $this->assertNull($tx->completed_at);
        $this->assertSame((int) $hub->id, (int) $tx->transfer_factory_id);
    }

    public function test_receive_at_hub_accepts_factory_from_disposal_list_without_transfer_flag(): void
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'hub_received_at')) {
            $this->markTestSkipped('transfer hub columns not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction();
        // ศูนย์พักใช้ลิสต์เดียวกับโรงกำจัด — โรงที่ไม่ได้ติ๊ก can_receive_transfer ต้องรับจบขาเก็บได้
        $hub->can_receive_transfer = false;
        $hub->save();

        $result = app(TransferHubService::class)->receiveAtHub($tx, (int) $user->id);

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertNotNull($tx->fresh()->hub_received_at);
        $this->assertNull($tx->fresh()->completed_at);
    }

    public function test_transfer_hub_uses_same_allowed_list_as_disposal_factory(): void
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'hub_received_at')) {
            $this->markTestSkipped('transfer hub columns not migrated');
        }

        [$route, $hospital, $inside, $outside] = $this->seedRouteHospitalAndFactories();

        $validateHub = function (int $hubId) use ($route, $hospital) {
            $validator = Validator::make([
                'delivery_mode' => 'via_transfer',
                'transfer_factory_id' => $hubId,
                'route_parent_zone_id' => $route->id,
                'hospital_id' => $hospital->id,
            ], []);
            TransactionDeliveryRules::afterValidation($validator);

            return $validator;
        };

        $this->assertFalse(
            $validateHub((int) $inside->id)->errors()->has('transfer_factory_id'),
            'โรงในสายงานเดียวกัน (ลิสต์เดียวกับโรงกำจัด) ต้องเลือกเป็นศูนย์พักได้แม้ไม่ติ๊กธงศูนย์พัก'
        );
        $this->assertTrue(
            $validateHub((int) $outside->id)->errors()->has('transfer_factory_id'),
            'โรงนอกสายงาน/ภูมิภาคต้องถูกปฏิเสธเหมือนโรงกำจัด'
        );
    }

    public function test_via_transfer_destination_factory_may_be_outside_route_region(): void
    {
        [$route, $hospital, $inside, $outside] = $this->seedRouteHospitalAndFactories();
        $guard = app(TransactionWriteGuard::class);

        // โหมดส่งตรง: ปลายทางนอกสายงาน/ภูมิภาคถูกปฏิเสธเหมือนเดิม
        try {
            $guard->assertRouteHospitalAndFactory((int) $route->id, (int) $hospital->id, (int) $outside->id, false);
            $this->fail('โหมดส่งตรงต้องปฏิเสธโรงกำจัดนอกสายงาน/ภูมิภาค');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('factory_id', $e->errors());
        }

        // โหมดพักศูนย์: ปลายทางเลือกได้ทุกโรง ไม่จำกัดภาค (ส่งต่อหลายที่)
        $guard->assertRouteHospitalAndFactory((int) $route->id, (int) $hospital->id, (int) $outside->id, true);
        $guard->assertRouteHospitalAndFactory((int) $route->id, (int) $hospital->id, (int) $inside->id, true);
        $this->addToAssertionCount(2);
    }

    /**
     * @return array{0: ParentZone, 1: Hospital, 2: Factory, 3: Factory} [route, hospital, factory ในสาย, factory นอกภาค]
     */
    private function seedRouteHospitalAndFactories(): array
    {
        $suffix = Str::random(4);
        $region = ParentZone::query()->create([
            'inactive' => 0,
            'parent_id' => null,
            'parent_zone_name' => 'ภาคทดสอบ '.$suffix,
        ]);
        $route = ParentZone::query()->create([
            'inactive' => 0,
            'parent_id' => $region->id,
            'parent_zone_name' => 'สายทดสอบ '.$suffix,
        ]);
        $otherRegion = ParentZone::query()->create([
            'inactive' => 0,
            'parent_id' => null,
            'parent_zone_name' => 'ภาคอื่น '.$suffix,
        ]);
        $hospital = Hospital::query()->create([
            'inactive' => 0,
            'hospital_name' => 'รพ.ทดสอบสาย '.$suffix,
            'parent_zone_id' => $route->id,
        ]);
        $inside = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ศูนย์ในสาย '.$suffix,
            'full_name' => 'ศูนย์ในสาย '.$suffix,
            'parent_zone_id' => $route->id,
            'can_receive_transfer' => false,
        ]);
        $outside = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ศูนย์นอกภาค '.$suffix,
            'full_name' => 'ศูนย์นอกภาค '.$suffix,
            'parent_zone_id' => $otherRegion->id,
            'can_receive_transfer' => false,
        ]);

        return [$route, $hospital, $inside, $outside];
    }

    public function test_complete_at_factory_blocked_after_hub_receive(): void
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'hub_received_at')) {
            $this->markTestSkipped('transfer hub columns not migrated');
        }

        [$user, $tx] = $this->seedViaTransferTransaction();
        app(TransferHubService::class)->receiveAtHub($tx, (int) $user->id);
        $tx->refresh();

        $result = app(TransactionCollectionStatusService::class)
            ->completeAtFactory($tx, (int) $user->id, null, false);

        $this->assertSame('false', $result['fnsuccess']);
        $this->assertNull($tx->fresh()->completed_at);
    }

    public function test_load_split_and_complete_shipment(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 100.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        $trailerA = $this->ensureCar('TR-A-'.Str::random(3), VehicleKind::Trailer);
        $trailerB = $this->ensureCar('TR-B-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-'.Str::random(3), VehicleKind::Head10w);

        $load1 = $service->createLoad($tx->fresh(), (int) $trailerA->id, 40.0, (int) $user->id);
        $load2 = $service->createLoad($tx->fresh(), (int) $trailerB->id, 60.0, (int) $user->id);
        $this->assertTrue($load1['ok'], $load1['message']);
        $this->assertTrue($load2['ok'], $load2['message']);

        $dest = Factory::query()->where('id', '!=', $hub->id)->active()->first()
            ?? Factory::query()->create([
                'inactive' => 0,
                'shot_name' => 'ปลายทางทดสอบ',
                'full_name' => 'ปลายทางทดสอบ',
                'can_receive_transfer' => false,
                'can_dispose' => true,
            ]);
        if (SchemaCache::hasColumn('tb_factory', 'can_dispose')) {
            $dest->can_dispose = true;
            $dest->save();
        }

        $shipmentResult = $service->createShipment(
            [(int) $load1['load']->id, (int) $load2['load']->id],
            (int) $hub->id,
            (int) $dest->id,
            (int) $head->id,
            (int) $trailerA->id,
            (int) $user->id,
            null,
            (int) $user->id,
            '99/69',
        );
        $this->assertTrue($shipmentResult['ok'], $shipmentResult['message']);
        $shipment = $shipmentResult['shipment'];
        $this->assertSame(100.0, (float) $shipment->manifest_total_kg);

        $depart = $service->markDeparted($shipment, (int) $user->id);
        $this->assertTrue($depart['ok'], $depart['message']);

        $complete = $service->completeWithNonWeights(
            $shipment->fresh(),
            48.0,
            50.0,
            (int) $user->id,
            now()->toDateString(),
        );
        $this->assertTrue($complete['ok'], $complete['message']);
        $this->assertSame(TransferShipmentStatus::Completed, $complete['shipment']->status);
        $this->assertSame(98.0, (float) $complete['shipment']->non_total_kg);
        $this->assertNotNull($tx->fresh()->completed_at);
    }

    public function test_shipment_cannot_depart_without_haul_driver(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 50.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        $trailer = $this->ensureCar('TR-D-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-D-'.Str::random(3), VehicleKind::Head10w);
        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 50.0, (int) $user->id);
        $this->assertTrue($load['ok'], $load['message']);

        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางทีมลาก',
            'full_name' => 'ปลายทางทีมลาก',
            'can_dispose' => true,
        ]);

        // สร้างเที่ยวโดยยังไม่ระบุทีมงานถัดไป (คนขับทีมลาก)
        $created = $service->createShipment(
            [(int) $load['load']->id],
            (int) $hub->id,
            (int) $dest->id,
            (int) $head->id,
            (int) $trailer->id,
            null,
            null,
            (int) $user->id,
            '98/69',
        );
        $this->assertTrue($created['ok'], $created['message']);
        $shipment = $created['shipment'];

        $depart = $service->markDeparted($shipment->fresh(), (int) $user->id);
        $this->assertFalse($depart['ok']);
        $this->assertSame(TransferShipmentStatus::Draft, $shipment->fresh()->status);

        $assign = $service->updateShipmentMeta($shipment->fresh(), (int) $user->id, null, null, null, (int) $user->id, null);
        $this->assertTrue($assign['ok'], $assign['message']);

        $depart2 = $service->markDeparted($shipment->fresh(), (int) $user->id);
        $this->assertTrue($depart2['ok'], $depart2['message']);
    }

    public function test_shipments_list_shows_plate_team_destination_weight_and_latest_status(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 50.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        $suffix = Str::random(3);
        $trailer = $this->ensureCar('TR-L-'.$suffix, VehicleKind::Trailer);
        $head = $this->ensureCar('HD-L-'.$suffix, VehicleKind::Head10w);
        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 50.0, (int) $user->id);
        $this->assertTrue($load['ok'], $load['message']);

        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางลิสต์',
            'full_name' => 'โรงกำจัดปลายทางลิสต์ '.$suffix,
            'can_dispose' => true,
        ]);

        $created = $service->createShipment(
            [(int) $load['load']->id],
            (int) $hub->id,
            (int) $dest->id,
            (int) $head->id,
            (int) $trailer->id,
            (int) $user->id,
            null,
            (int) $user->id,
            '97/69',
        );
        $this->assertTrue($created['ok'], $created['message']);

        // สถานะล่าสุดจากแอปมือถือ (ทีมลากกดออกเดินทาง) เขียนลง shipment เดียวกัน
        $depart = $service->markDeparted($created['shipment']->fresh(), (int) $user->id);
        $this->assertTrue($depart['ok'], $depart['message']);

        $role = Role::query()->create([
            'name' => 'Xfer List '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);

        $response = $this->actingAs($user)->get(route('transfer-hub.shipments'));
        $response->assertOk();
        $response->assertSee('รหัสรายการ');
        $response->assertSee('ทะเบียนหัว / พ่วง');
        $response->assertSee('เจ้าหน้าที่ขนส่ง');
        $response->assertSee('น้ำหนักชั่ง (กก.)');
        $response->assertSee('สถานะล่าสุด');
        $response->assertDontSee('NON');
        $response->assertSee('HD-L-'.$suffix);
        $response->assertSee('TR-L-'.$suffix);
        $response->assertSee('Transfer Tester');
        $response->assertSee('โรงกำจัดปลายทางลิสต์ '.$suffix);
        $response->assertSee('50.00');
        $response->assertSee('ออกจากศูนย์พักแล้ว');
    }

    public function test_transfer_overview_page_groups_backlog_and_shipments(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 50.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        $role = Role::query()->create([
            'name' => 'Xfer Overview '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);

        $response = $this->actingAs($user)->get(route('transfer-hub.yard'));
        $response->assertOk();
        // การ์ดสรุปสถานะ + 2 กลุ่มงานในหน้าเดียว
        $response->assertSee('รายการส่งต่อ');
        $response->assertSee('รอขึ้นรถ');
        $response->assertSee('รอส่งไปศูนย์กำจัด');
        $response->assertDontSee('จัดเที่ยวจากรายการที่ขึ้นรถแล้ว');
        $response->assertSee('รอออกเดินทาง');
        $response->assertSee('กำลังส่งต่อ');
        $response->assertSee('ปิดเที่ยวแล้ว');
        // รายการที่รับที่ศูนย์แล้วต้องโผล่ในกลุ่มรอขึ้นรถ
        $response->assertSee((string) $tx->ref_no);
        // เมนูย่อยเหลือเฉพาะรายการหลัก
        $response->assertSee('รายการขอยกเลิก');
        $response->assertDontSee('คิวศูนย์พัก/ขนถ่าย');

        // ปุ่มเพิ่มรายการส่งต่ออยู่บนหัวหน้าแทนปุ่มรายงานเดิม และลิงก์ไปหน้าเพิ่มแบบเต็มหน้า (ไม่มี modal)
        $response->assertSee('เพิ่มรายการส่งต่อ');
        $response->assertSee(route('transfer-hub.shipments.create'), false);
        $response->assertDontSee('addTransferOpen');
        $response->assertDontSee('รายงานขนถ่าย');

        // แท็บรอส่งไปศูนย์กำจัดแสดงตารางพร้อมสถานะล่าสุด (ไม่มีปุ่มดูเที่ยวทั้งหมดซ้ำ)
        $shipmentsTab = $this->actingAs($user)->get(route('transfer-hub.yard', ['tab' => 'shipments']));
        $shipmentsTab->assertOk();
        $shipmentsTab->assertSee('สถานะล่าสุด');
        $shipmentsTab->assertSee('เพิ่มรายการส่งต่อ');
        $shipmentsTab->assertDontSee('ดูเที่ยวทั้งหมด');
        $shipmentsTab->assertSee('รายงานขนถ่าย');

        // การส่งต่อทำจากปุ่ม "เพิ่มรายการส่งต่อ" ทางเดียว — ตารางรอขึ้นรถไม่มีช่องติ๊ก/ปุ่มท้ายแถว/modal
        $response->assertDontSee('ส่งต่อรายการ');
        $response->assertDontSee('บันทึกส่งต่อ');
        $response->assertDontSee('ส่งต่อที่เลือก');
        $response->assertDontSee('สร้างเที่ยวส่งต่อ');
    }

    public function test_create_transfer_page_builds_shipment_with_destination_crew_and_multiple_items(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 50.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        [, $tx2] = $this->seedViaTransferTransaction(manifestKg: 30.0);
        $service->receiveAtHub($tx2, (int) $user->id, (int) $hub->id);

        // รายการของศูนย์พักอื่น (ต้องรวมเข้าเที่ยวเดียวกันไม่ได้)
        [, $txOtherHub, $otherHub] = $this->seedViaTransferTransaction(manifestKg: 20.0);
        $service->receiveAtHub($txOtherHub, (int) $user->id);

        $role = Role::query()->create([
            'name' => 'Xfer Add Item '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);

        // ปลายทางอยู่ภาค A; คนขับ/รถต้องผูกสายงานในภาค A เท่านั้น (ผูกภาค B จะบันทึกไม่ได้)
        $suffix = Str::random(4);
        $regionA = ParentZone::query()->create(['inactive' => 0, 'parent_id' => null, 'parent_zone_name' => 'ภาคปลายทาง '.$suffix]);
        $routeA = ParentZone::query()->create(['inactive' => 0, 'parent_id' => $regionA->id, 'parent_zone_name' => 'สายปลายทาง '.$suffix]);
        $regionB = ParentZone::query()->create(['inactive' => 0, 'parent_id' => null, 'parent_zone_name' => 'ภาคอื่น '.$suffix]);
        $routeB = ParentZone::query()->create(['inactive' => 0, 'parent_id' => $regionB->id, 'parent_zone_name' => 'สายอื่น '.$suffix]);

        $destination = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางเพิ่มหลายรายการ',
            'full_name' => 'ปลายทางเพิ่มหลายรายการ',
            'can_dispose' => true,
            'parent_zone_id' => $regionA->id,
        ]);

        $driverOk = User::query()->create([
            'uname' => 'xfer_driver_ok_'.Str::random(4),
            'full_name' => 'คนขับภาคปลายทาง',
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
        $driverOk->workRoutes()->attach($routeA->id);
        $driverWrong = User::query()->create([
            'uname' => 'xfer_driver_no_'.Str::random(4),
            'full_name' => 'คนขับภาคอื่น',
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
        $driverWrong->workRoutes()->attach($routeB->id);

        $trailer = $this->ensureCar('TR-A-'.Str::random(3), VehicleKind::Trailer);
        $trailer->parentZones()->attach($routeA->id);
        $head = $this->ensureCar('HD-A-'.Str::random(3), VehicleKind::Head10w);
        $head->parentZones()->attach($routeA->id);

        // ปุ่มเพิ่มรายการส่งต่อพาไปหน้าเพิ่มแบบเต็มหน้า (ไม่มี modal และไม่มีช่องเลือกศูนย์พัก)
        $yard = $this->actingAs($user)->get(route('transfer-hub.yard', ['tab' => 'shipments']));
        $yard->assertOk();
        $yard->assertSee('เพิ่มรายการส่งต่อ');
        $yard->assertSee(route('transfer-hub.shipments.create'), false);
        $yard->assertDontSee('addTransferOpen');

        $createPage = $this->actingAs($user)->get(route('transfer-hub.shipments.create'));
        $createPage->assertOk();
        $createPage->assertSee('เพิ่มรายการส่งต่อ');
        $createPage->assertSee('โรงกำจัดปลายทาง');
        $createPage->assertSee('คนขับรถ (เจ้าหน้าที่ขนส่ง)');
        $createPage->assertSee('ทะเบียนหัวรถ');
        $createPage->assertSee('รายการที่รอส่งต่อ');
        // เลือกทีมงานและรถแบบพิมพ์ค้นหาได้เหมือนฟอร์มเก็บขน และทะเบียนรถไม่มีวงเล็บชนิดรถ
        $createPage->assertSee('ค้นหาชื่อคนขับ');
        $createPage->assertSee('ค้นหาทะเบียนหัวรถ');
        $createPage->assertSee('ค้นหาทะเบียนพ่วง');
        $createPage->assertDontSee('(truck)');
        $createPage->assertSee((string) $tx->ref_no);
        $createPage->assertSee((string) $tx2->ref_no);
        $createPage->assertDontSee('name="transfer_factory_id"', false);

        // คนขับที่ผูกสายงานคนละภาคกับปลายทาง → บันทึกไม่ได้
        $mismatch = $this->actingAs($user)->post(route('transfer-hub.shipments.create.store'), [
            'destination_factory_id' => $destination->id,
            'driver_id' => $driverWrong->id,
            'trailer_car_id' => $trailer->id,
            'head_car_id' => $head->id,
            'transaction_ids' => [$tx->id],
        ]);
        $mismatch->assertRedirect();
        $mismatch->assertSessionHas('error');
        $this->assertSame(0, TransferShipment::query()->count());

        // เลือกรายการคนละศูนย์พัก → บันทึกไม่ได้ (ศูนย์พักดึงจากรายการ ไม่ต้องเลือกเอง)
        $mixedHubs = $this->actingAs($user)->post(route('transfer-hub.shipments.create.store'), [
            'destination_factory_id' => $destination->id,
            'driver_id' => $driverOk->id,
            'trailer_car_id' => $trailer->id,
            'head_car_id' => $head->id,
            'transaction_ids' => [$tx->id, $txOtherHub->id],
        ]);
        $mixedHubs->assertRedirect();
        $mixedHubs->assertSessionHas('error');
        $this->assertSame(0, TransferShipment::query()->count());

        // สร้างรายการส่งต่อหลายรายการในครั้งเดียว → ไปหน้ารายละเอียด TS ทันที
        $create = $this->actingAs($user)->post(route('transfer-hub.shipments.create.store'), [
            'destination_factory_id' => $destination->id,
            'driver_id' => $driverOk->id,
            'trailer_car_id' => $trailer->id,
            'head_car_id' => $head->id,
            'transaction_ids' => [$tx->id, $tx2->id],
        ]);
        $shipment = TransferShipment::query()->latest('id')->first();
        $this->assertNotNull($shipment);
        $create->assertRedirect(route('transfer-hub.shipments.show', $shipment));
        $create->assertSessionHas('success');
        $this->assertSame(TransferShipmentStatus::Draft, $shipment->status);
        $this->assertMatchesRegularExpression('/^TS-\d{10}$/', (string) $shipment->trip_label);
        // ศูนย์พักมาจากรายการที่เลือก (ศูนย์เดียวกับรายการเก็บขน), ไม่ได้มาจากฟอร์ม
        $this->assertSame((int) $hub->id, (int) $shipment->transfer_factory_id);
        $this->assertSame((int) $destination->id, (int) $shipment->destination_factory_id);
        $this->assertSame((int) $trailer->id, (int) $shipment->trailer_car_id);
        $this->assertSame((int) $driverOk->id, (int) $shipment->driver_id);
        $this->assertSame(2, TransferLoad::query()->where('transfer_shipment_id', $shipment->id)->count());
        $this->assertSame(80.0, (float) $shipment->fresh()->manifest_total_kg);
        $this->assertSame((int) $destination->id, (int) $tx->fresh()->factory_id);
        $this->assertSame((int) $destination->id, (int) $tx2->fresh()->factory_id);

        // หน้ารายละเอียดยังแก้ข้อมูลเที่ยวและเพิ่มรายการภายหลังได้
        $show = $this->actingAs($user)->get(route('transfer-hub.shipments.show', $shipment));
        $show->assertOk();
        $show->assertSee('รายการ '.$shipment->trip_label);
        $show->assertSee('โรงกำจัดปลายทางและทีมขนส่ง');
        $show->assertSee('เพิ่มรายการจากคิวรอขึ้นรถของศูนย์พักนี้');

        // ถ่ายขึ้นครบแล้วต้องออกจากคิวรอขึ้นรถ
        $backlog = $this->actingAs($user)->get(route('transfer-hub.yard'));
        $backlog->assertOk();
        $backlog->assertDontSee((string) $tx->ref_no);
        $backlog->assertDontSee((string) $tx2->ref_no);

        // เที่ยวที่ยังไม่เลือกพ่วง/หัวรถ ต้องเพิ่มรายการภายหลังไม่ได้
        [, $tx3] = $this->seedViaTransferTransaction(manifestKg: 20.0);
        $service->receiveAtHub($tx3, (int) $user->id, (int) $hub->id);
        $emptyShipment = TransferShipment::query()->create([
            'trip_label' => $service->nextRefNo(),
            'shipment_date' => now()->toDateString(),
            'transfer_factory_id' => $hub->id,
            'status' => TransferShipmentStatus::Draft,
            'created_by' => $user->id,
            'update_by' => $user->id,
            'inactive' => 0,
        ]);
        $blocked = $this->actingAs($user)->post(route('transfer-hub.shipments.items.store', $emptyShipment), [
            'transaction_ids' => [$tx3->id],
        ]);
        $blocked->assertRedirect();
        $blocked->assertSessionHas('error');
        $this->assertSame(0, TransferLoad::query()->where('transaction_id', $tx3->id)->count());
    }

    public function test_create_transfer_page_scopes_backlog_to_officer_work_routes_except_admin(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        $service = app(TransferHubService::class);
        $suffix = Str::random(4);
        $regionA = ParentZone::query()->create(['inactive' => 0, 'parent_id' => null, 'parent_zone_name' => 'ภาคสายงาน '.$suffix]);
        $routeA = ParentZone::query()->create(['inactive' => 0, 'parent_id' => $regionA->id, 'parent_zone_name' => 'สายงานของฉัน '.$suffix]);
        $regionB = ParentZone::query()->create(['inactive' => 0, 'parent_id' => null, 'parent_zone_name' => 'ภาคอีกสาย '.$suffix]);
        $routeB = ParentZone::query()->create(['inactive' => 0, 'parent_id' => $regionB->id, 'parent_zone_name' => 'สายงานคนอื่น '.$suffix]);

        // รายการรอส่งต่อศูนย์พักเดียวกัน แต่คนละสายงาน
        [$seedUser, $txIn, $hub] = $this->seedViaTransferTransaction(manifestKg: 40.0);
        $service->receiveAtHub($txIn, (int) $seedUser->id);
        $txIn->route_parent_zone_id = $routeA->id;
        $txIn->save();

        [, $txOut] = $this->seedViaTransferTransaction(manifestKg: 25.0);
        $service->receiveAtHub($txOut, (int) $seedUser->id, (int) $hub->id);
        $txOut->route_parent_zone_id = $routeB->id;
        $txOut->save();

        $makeRole = fn (string $name) => Role::query()->create([
            'name' => $name,
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $makeUser = function (string $uname) {
            return User::query()->create([
                'uname' => $uname.'_'.Str::random(4),
                'full_name' => 'เจ้าหน้าที่ '.$uname,
                'email' => Str::random(8).'@example.com',
                'password' => bcrypt('password'),
                'inactive' => 0,
            ]);
        };

        // เจ้าหน้าที่สายงาน A (ไม่ใช่ผู้ดูแลระบบ)
        $officer = $makeUser('route_officer');
        $officer->roles()->attach($makeRole('Xfer Route Officer '.Str::random(4))->id);
        $officer->workRoutes()->attach($routeA->id);

        // เห็นเฉพาะรายการสายงานของตัวเอง พร้อมข้อความบอกขอบเขต
        $page = $this->actingAs($officer)->get(route('transfer-hub.shipments.create'));
        $page->assertOk();
        $page->assertSee((string) $txIn->ref_no);
        $page->assertDontSee((string) $txOut->ref_no);
        $page->assertSee('แสดงเฉพาะรายการใน');

        // ปลายทาง/คนขับ/รถผูกสายงาน A เพื่อให้ขั้นต่อไปเหลือเฉพาะกฎสายงานของรายการเป็นตัวตัดสิน
        $destination = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางสายงาน '.$suffix,
            'full_name' => 'ปลายทางสายงาน '.$suffix,
            'can_dispose' => true,
            'parent_zone_id' => $regionA->id,
        ]);
        $driver = $makeUser('route_driver');
        $driver->workRoutes()->attach($routeA->id);
        $trailer = $this->ensureCar('TR-S-'.Str::random(3), VehicleKind::Trailer);
        $trailer->parentZones()->attach($routeA->id);
        $head = $this->ensureCar('HD-A-'.Str::random(3), VehicleKind::Head10w);
        $head->parentZones()->attach($routeA->id);

        // ส่งรายการนอกสายงาน (หรือผสมสายงาน) เข้ามาตรง ๆ ก็บันทึกไม่ได้
        foreach ([[$txOut->id], [$txIn->id, $txOut->id]] as $ids) {
            $denied = $this->actingAs($officer)->post(route('transfer-hub.shipments.create.store'), [
                'destination_factory_id' => $destination->id,
                'driver_id' => $driver->id,
                'trailer_car_id' => $trailer->id,
                'head_car_id' => $head->id,
                'transaction_ids' => $ids,
            ]);
            $denied->assertRedirect();
            $denied->assertSessionHas('error');
            $this->assertSame(0, TransferShipment::query()->count());
        }

        // เลือกเฉพาะรายการในสายงานของตัวเอง → สร้างได้ตามปกติ
        $allowed = $this->actingAs($officer)->post(route('transfer-hub.shipments.create.store'), [
            'destination_factory_id' => $destination->id,
            'driver_id' => $driver->id,
            'trailer_car_id' => $trailer->id,
            'head_car_id' => $head->id,
            'transaction_ids' => [$txIn->id],
        ]);
        $allowed->assertSessionHas('success');
        $this->assertSame(1, TransferShipment::query()->count());

        // Super Admin (Admin) ผูกสายงาน A เหมือนกัน แต่ยังเห็นทุกรายการตามกฎเดิม
        $admin = $makeUser('route_admin');
        $admin->roles()->attach($makeRole('Admin')->id);
        $admin->workRoutes()->attach($routeA->id);

        $adminPage = $this->actingAs($admin)->get(route('transfer-hub.shipments.create'));
        $adminPage->assertOk();
        $adminPage->assertSee((string) $txOut->ref_no);
        $adminPage->assertDontSee('แสดงเฉพาะรายการใน');
    }

    public function test_seed_demo_command_spreads_pending_transactions_across_hospitals_and_hubs(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        Storage::fake('local');

        $transactions = collect();
        for ($i = 0; $i < 4; $i++) {
            [, $tx] = $this->seedViaTransferTransaction();
            $tx->delivery_mode = 'direct';
            $tx->transfer_factory_id = null;
            $tx->save();
            $transactions->push($tx->fresh());
        }

        $exitCode = Artisan::call('transfer-hub:seed-demo', [
            '--execute' => true,
            '--count' => 4,
            '--hub-count' => 2,
            '--per-hospital' => 1,
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('ผลการสุ่ม: 4 รายการ จาก 4 โรงพยาบาล กระจายไป 2 ศูนย์พัก', Artisan::output());
        Storage::disk('local')->assertExists('transfer-hub-demo-backup.json');

        $seeded = $transactions->map(fn (Transaction $tx) => $tx->fresh());
        $this->assertTrue($seeded->every(fn (Transaction $tx) => $tx->isViaTransfer() && $tx->hub_received_at !== null));
        $this->assertSame(4, $seeded->pluck('hospital_id')->unique()->count());
        $this->assertSame(2, $seeded->pluck('transfer_factory_id')->unique()->count());

        $undoExitCode = Artisan::call('transfer-hub:seed-demo', ['--undo' => true]);
        $this->assertSame(0, $undoExitCode);
        $restored = $transactions->map(fn (Transaction $tx) => $tx->fresh());
        $this->assertTrue($restored->every(
            fn (Transaction $tx) => $tx->delivery_mode === 'direct'
                && $tx->transfer_factory_id === null
                && $tx->hub_received_at === null
        ));
    }

    public function test_forward_from_backlog_syncs_hub_creates_trip_and_joins_existing_draft(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 50.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        $role = Role::query()->create([
            'name' => 'Xfer Forward '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);

        $newHub = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ศูนย์พักใหม่ทดสอบ',
            'full_name' => 'ศูนย์พักใหม่ทดสอบ',
            'can_receive_transfer' => true,
            'can_dispose' => true,
        ]);
        $trailer = $this->ensureCar('TR-F-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-F-'.Str::random(3), VehicleKind::Head10w);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางส่งต่อทดสอบ',
            'full_name' => 'ปลายทางส่งต่อทดสอบ',
            'can_dispose' => true,
        ]);

        // ส่งต่อใบแรก + เปลี่ยนศูนย์พักใน modal → ต้องอัปเดตที่รายการเก็บขนให้ตรงกัน
        $response = $this->actingAs($user)->post(route('transfer-hub.forward', $tx), [
            'transfer_factory_id' => $newHub->id,
            'trailer_car_id' => $trailer->id,
            'head_car_id' => $head->id,
            'driver_id' => $user->id,
            'destination_factory_id' => $dest->id,
            'weight_kg' => 50,
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame((int) $newHub->id, (int) $tx->fresh()->transfer_factory_id);
        $load = TransferLoad::query()->where('transaction_id', $tx->id)->first();
        $this->assertNotNull($load);
        $this->assertSame((int) $trailer->id, (int) $load->loaded_onto_car_id);
        $this->assertSame((int) $newHub->id, (int) $load->transfer_factory_id);
        $this->assertNotNull($load->transfer_shipment_id);

        $shipment = TransferShipment::query()->find($load->transfer_shipment_id);
        $this->assertNotNull($shipment);
        $this->assertSame(TransferShipmentStatus::Draft, $shipment->status);
        $this->assertMatchesRegularExpression('/^TS-\d{6}0001$/', (string) $shipment->trip_label);
        $this->assertSame(50.0, (float) $shipment->manifest_total_kg);
        // createShipment ตั้งปลายทางให้รายการที่ยังไม่รู้โรงกำจัด
        $this->assertSame((int) $dest->id, (int) $tx->fresh()->factory_id);

        // ส่งต่อใบที่สองเข้าพ่วงคันเดิม → ต้องรวมเข้าเที่ยวร่างเดิม ไม่สร้างเที่ยวใหม่
        [$user2, $tx2] = $this->seedViaTransferTransaction(manifestKg: 30.0);
        $service->receiveAtHub($tx2, (int) $user->id);

        $response2 = $this->actingAs($user)->post(route('transfer-hub.forward', $tx2), [
            'transfer_factory_id' => $newHub->id,
            'trailer_car_id' => $trailer->id,
            'weight_kg' => 30,
        ]);
        $response2->assertRedirect();
        $response2->assertSessionHas('success');

        $this->assertSame(1, TransferShipment::query()->count());
        $load2 = TransferLoad::query()->where('transaction_id', $tx2->id)->first();
        $this->assertSame((int) $shipment->id, (int) $load2->transfer_shipment_id);
        $this->assertSame(80.0, (float) $shipment->fresh()->manifest_total_kg);

        // ถ่ายขึ้นครบ Manifest แล้วทั้งสองใบ → ต้องไม่ค้างในแท็บรอขึ้นรถ
        $yard = $this->actingAs($user)->get(route('transfer-hub.yard'));
        $yard->assertOk();
        $yard->assertDontSee((string) $tx->ref_no);
        $yard->assertDontSee((string) $tx2->ref_no);

        // ปุ่มย้อนกลับในหน้ารายละเอียดต้องพาไปแท็บรอส่งไปศูนย์กำจัดของหน้ารายการส่งต่อ
        $show = $this->actingAs($user)->get(route('transfer-hub.shipments.show', $shipment));
        $show->assertOk();
        $show->assertSee('รายการ '.(string) $shipment->trip_label);
        $show->assertSee('href="'.route('transfer-hub.yard', ['tab' => 'shipments']).'"', false);
    }

    public function test_forward_modal_previews_draft_trip_and_keeps_input_after_failed_save(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 40.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        $role = Role::query()->create([
            'name' => 'Xfer Modal '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);

        // เที่ยวร่างของพ่วงคันหนึ่งที่ศูนย์พักนี้ → modal ต้องได้ข้อมูลไปพรีวิว "รวมเข้าเที่ยวเดิม"
        $trailer = $this->ensureCar('TR-M-'.Str::random(3), VehicleKind::Trailer);
        [, $otherTx] = $this->seedViaTransferTransaction(manifestKg: 20.0);
        $otherTx->transfer_factory_id = $hub->id;
        $otherTx->save();
        $service->receiveAtHub($otherTx->fresh(), (int) $user->id);
        $draft = $service->forwardTransaction($otherTx->fresh(), [
            'transfer_factory_id' => (int) $hub->id,
            'head_car_id' => null,
            'trailer_car_id' => (int) $trailer->id,
            'driver_id' => null,
            'destination_factory_id' => null,
            'weight_kg' => 20.0,
        ], (int) $user->id);
        $this->assertTrue($draft['ok'], $draft['message']);
        $this->assertSame(
            (int) $draft['shipment']->id,
            (int) $service->findMergeableDraft((int) $hub->id, (int) $trailer->id, null)?->id,
        );

        // บันทึกไม่ผ่าน (น้ำหนักเกิน Manifest) → กลับมาพร้อมค่าเดิม
        $failed = $this->actingAs($user)
            ->from(route('transfer-hub.yard'))
            ->post(route('transfer-hub.forward', $tx), [
                'transfer_factory_id' => $hub->id,
                'trailer_car_id' => $trailer->id,
                'weight_kg' => 999,
            ]);
        $failed->assertRedirect(route('transfer-hub.yard'));
        $failed->assertSessionHas('error');
        $failed->assertSessionHasInput('forward_transaction_id', $tx->id);
        $failed->assertSessionHasInput('weight_kg', 999);
        $this->assertSame(0, TransferLoad::query()->where('transaction_id', $tx->id)->count());
    }

    public function test_forward_batch_puts_all_selected_items_into_one_trip_and_merges_next_batch(): void
    {
        [$user, $hub, $txs] = $this->seedBatchContext([50.0, 30.0, 20.0]);
        $trailer = $this->ensureCar('TR-B-'.Str::random(3), VehicleKind::Trailer);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางชุดทดสอบ',
            'full_name' => 'ปลายทางชุดทดสอบ',
            'can_dispose' => true,
        ]);

        // เลือก 2 รายการ — ใบแรกถ่ายขึ้นเต็ม ใบสองถ่ายขึ้นบางส่วน (20 จาก 30)
        $response = $this->actingAs($user)->post(route('transfer-hub.forward-batch'), [
            'transfer_factory_id' => $hub->id,
            'trailer_car_id' => $trailer->id,
            'driver_id' => $user->id,
            'destination_factory_id' => $dest->id,
            'items' => [
                ['transaction_id' => $txs[0]->id, 'weight_kg' => 50],
                ['transaction_id' => $txs[1]->id, 'weight_kg' => 20],
            ],
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionMissing('error');

        $this->assertSame(1, TransferShipment::query()->count(), 'ทุกรายการต้องเข้าเที่ยวเดียวกัน');
        $shipment = TransferShipment::query()->firstOrFail();
        $this->assertSame(70.0, (float) $shipment->manifest_total_kg);
        $this->assertSame((int) $trailer->id, (int) $shipment->trailer_car_id);
        $this->assertSame((int) $dest->id, (int) $txs[0]->fresh()->factory_id);
        $this->assertSame(2, TransferLoad::query()->whereNotNull('transfer_shipment_id')->count());

        // ส่วนที่เหลือของใบสอง (10 กก.) ยังอยู่ในรอขึ้นรถ
        $service = app(TransferHubService::class);
        $this->assertSame(10.0, $service->remainingManifestKg($txs[1]->fresh()));

        // ชุดถัดไปที่รถคันเดิม → รวมเข้าเที่ยวร่างเดิม ไม่เปิดเที่ยวใหม่
        $second = $this->actingAs($user)->post(route('transfer-hub.forward-batch'), [
            'transfer_factory_id' => $hub->id,
            'trailer_car_id' => $trailer->id,
            'items' => [
                ['transaction_id' => $txs[1]->id, 'weight_kg' => 10],
                ['transaction_id' => $txs[2]->id, 'weight_kg' => 20],
            ],
        ]);
        $second->assertSessionHas('success');
        $this->assertSame(1, TransferShipment::query()->count());
        $this->assertSame(100.0, (float) $shipment->fresh()->manifest_total_kg);
    }

    public function test_forward_batch_saves_valid_items_and_keeps_failed_ones_open_with_reasons(): void
    {
        [$user, $hub, $txs] = $this->seedBatchContext([50.0, 30.0, 20.0]);
        $trailer = $this->ensureCar('TR-F-'.Str::random(3), VehicleKind::Trailer);
        $otherHub = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ศูนย์พักอื่น',
            'full_name' => 'ศูนย์พักอื่น',
            'can_receive_transfer' => true,
            'can_dispose' => true,
        ]);
        $txs[2]->transfer_factory_id = $otherHub->id;
        $txs[2]->save();

        $response = $this->actingAs($user)
            ->from(route('transfer-hub.yard'))
            ->post(route('transfer-hub.forward-batch'), [
                'transfer_factory_id' => $hub->id,
                'trailer_car_id' => $trailer->id,
                'items' => [
                    ['transaction_id' => $txs[0]->id, 'weight_kg' => 50],
                    ['transaction_id' => $txs[1]->id, 'weight_kg' => 999],
                    ['transaction_id' => $txs[2]->id, 'weight_kg' => 20],
                ],
            ]);

        $response->assertRedirect(route('transfer-hub.yard'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('error');
        $errors = session('forward_batch_errors');
        $this->assertArrayHasKey($txs[1]->id, $errors);
        $this->assertStringContainsString('เกิน Manifest', $errors[$txs[1]->id]);
        $this->assertArrayHasKey($txs[2]->id, $errors);
        $this->assertStringContainsString('ศูนย์พัก', $errors[$txs[2]->id]);
        $this->assertArrayNotHasKey($txs[0]->id, $errors);

        // ใบแรกบันทึกแล้ว ใบที่ไม่ผ่านไม่มีโหลดค้าง
        $this->assertSame(1, TransferLoad::query()->count());
        $this->assertSame(0, TransferLoad::query()->whereIn('transaction_id', [$txs[1]->id, $txs[2]->id])->count());
    }

    public function test_forward_batch_validates_input_and_enforces_permission(): void
    {
        [$user, $hub, $txs] = $this->seedBatchContext([50.0]);
        $trailer = $this->ensureCar('TR-V-'.Str::random(3), VehicleKind::Trailer);

        // ไม่เลือกรายการ / รายการซ้ำ / เกิน 50 รายการ
        $this->actingAs($user)->post(route('transfer-hub.forward-batch'), [
            'transfer_factory_id' => $hub->id,
            'trailer_car_id' => $trailer->id,
            'items' => [],
        ])->assertSessionHasErrors('items');

        $this->actingAs($user)->post(route('transfer-hub.forward-batch'), [
            'transfer_factory_id' => $hub->id,
            'trailer_car_id' => $trailer->id,
            'items' => [
                ['transaction_id' => $txs[0]->id, 'weight_kg' => 10],
                ['transaction_id' => $txs[0]->id, 'weight_kg' => 10],
            ],
        ])->assertSessionHasErrors('items.1.transaction_id');

        $tooMany = array_fill(0, 51, ['transaction_id' => $txs[0]->id, 'weight_kg' => 1]);
        $this->actingAs($user)->post(route('transfer-hub.forward-batch'), [
            'transfer_factory_id' => $hub->id,
            'trailer_car_id' => $trailer->id,
            'items' => $tooMany,
        ])->assertSessionHasErrors('items');

        // ไม่เลือกรถเลย → ทุกรายการไม่ผ่าน ไม่เกิดโหลด/เที่ยว
        $noCar = $this->actingAs($user)->post(route('transfer-hub.forward-batch'), [
            'transfer_factory_id' => $hub->id,
            'items' => [['transaction_id' => $txs[0]->id, 'weight_kg' => 10]],
        ]);
        $noCar->assertSessionHas('error');
        $this->assertSame(0, TransferLoad::query()->count());
        $this->assertSame(0, TransferShipment::query()->count());

        // ผู้ใช้ที่มีบทบาทแต่ไม่มีสิทธิ์ transactions (ผู้ใช้ไม่มีบทบาทเลย = อนุญาตตามพฤติกรรมเดิมของระบบ)
        $outsider = User::query()->create([
            'uname' => 'noperm_'.Str::random(6),
            'full_name' => 'No Permission',
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
        $outsider->roles()->attach(Role::query()->create([
            'name' => 'Xfer NoPerm '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => false],
        ])->id);
        $this->actingAs($outsider)->post(route('transfer-hub.forward-batch'), [
            'transfer_factory_id' => $hub->id,
            'trailer_car_id' => $trailer->id,
            'items' => [['transaction_id' => $txs[0]->id, 'weight_kg' => 10]],
        ])->assertForbidden();
        $this->assertSame(0, TransferLoad::query()->count());
    }

    public function test_yard_backlog_has_no_selection_column_or_row_forward_button(): void
    {
        [$user, $hub, $txs] = $this->seedBatchContext([50.0, 30.0]);

        $page = $this->actingAs($user)->get(route('transfer-hub.yard'));
        $page->assertOk();
        // รายการยังแสดง แต่ส่งต่อทำได้ทางปุ่ม "เพิ่มรายการส่งต่อ" ทางเดียว
        $page->assertSee((string) $txs[0]->ref_no);
        $page->assertSee(route('transfer-hub.shipments.create'), false);
        $page->assertDontSee('ส่งต่อที่เลือก');
        $page->assertDontSee('ล้างที่เลือก');
        $page->assertDontSee('เลือก '.$txs[0]->ref_no);
        $page->assertDontSee('transferForward(', false);
        $page->assertDontSee('ส่งต่อรายการ');
    }

    /**
     * สร้างรายการที่รับเข้าศูนย์พักเดียวกันหลายรายการ + ผู้ใช้ที่มีสิทธิ์ transactions
     *
     * @param  list<float>  $manifests
     * @return array{0: User, 1: Factory, 2: list<Transaction>}
     */
    private function seedBatchContext(array $manifests): array
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        $service = app(TransferHubService::class);
        [$user, $first, $hub] = $this->seedViaTransferTransaction(manifestKg: $manifests[0]);
        $service->receiveAtHub($first, (int) $user->id);
        $txs = [$first->fresh()];

        foreach (array_slice($manifests, 1) as $kg) {
            [, $tx] = $this->seedViaTransferTransaction(manifestKg: $kg);
            $tx->transfer_factory_id = $hub->id;
            $tx->save();
            $service->receiveAtHub($tx->fresh(), (int) $user->id);
            $txs[] = $tx->fresh();
        }

        $role = Role::query()->create([
            'name' => 'Xfer Batch '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);

        return [$user, $hub, $txs];
    }

    public function test_shipment_detail_opens_in_view_mode_with_departure_checklist_and_edit_form(): void
    {
        [$user, $hub, $txs] = $this->seedBatchContext([50.0]);
        $trailer = $this->ensureCar('TR-S-'.Str::random(3), VehicleKind::Trailer);
        $service = app(TransferHubService::class);

        $created = $service->forwardTransaction($txs[0], [
            'transfer_factory_id' => (int) $hub->id,
            'head_car_id' => null,
            'trailer_car_id' => (int) $trailer->id,
            'driver_id' => null,
            'destination_factory_id' => null,
            'weight_kg' => 50.0,
        ], (int) $user->id);
        $this->assertTrue($created['ok'], $created['message']);
        $shipment = $created['shipment'];

        // ร่างที่ข้อมูลยังไม่ครบ: บอกว่าขาดอะไร และห้ามออกเดินทาง (กฎเดียวกับ markDeparted)
        $blockers = $shipment->fresh()->departureBlockers();
        $this->assertSame(['destination', 'cars', 'driver'], array_keys($blockers));
        $this->assertSame(reset($blockers), $service->markDeparted($shipment->fresh(), (int) $user->id)['message']);

        $page = $this->actingAs($user)->get(route('transfer-hub.shipments.show', $shipment));
        $page->assertOk();
        $page->assertSee('x-data="{ editing: false', false);
        $page->assertSee('ก่อนออกจากศูนย์พักต้องมี');
        $page->assertSee('ทะเบียนหัวรถ และพ่วง (ต้องมีทั้งสอง)');
        $page->assertSee('ความคืบหน้าของเที่ยว');
        $page->assertSee('shipmentCrewForm(', false);
        $page->assertSee('name="destination_factory_id"', false);
        $page->assertSee('name="shipment_date"', false);
        $page->assertSee('เพิ่มรายการจากคิวรอขึ้นรถของศูนย์พักนี้');
        $page->assertSee('บันทึกการแก้ไข');
        // ปุ่มออกเดินทางปิดไว้จนกว่าข้อมูลจะครบ
        $page->assertSee('name="action" value="depart" disabled', false);
    }

    public function test_shipment_edit_saves_meta_and_adds_items_atomically(): void
    {
        [$user, $hub, $txs] = $this->seedBatchContext([50.0, 30.0, 20.0]);
        $trailer = $this->ensureCar('TR-E-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-E-'.Str::random(3), VehicleKind::Head10w);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางแก้ไข',
            'full_name' => 'ปลายทางแก้ไข',
            'can_dispose' => true,
        ]);
        $service = app(TransferHubService::class);
        $shipment = $service->forwardTransaction($txs[0], [
            'transfer_factory_id' => (int) $hub->id,
            'head_car_id' => null,
            'trailer_car_id' => (int) $trailer->id,
            'driver_id' => null,
            'destination_factory_id' => null,
            'weight_kg' => 50.0,
        ], (int) $user->id)['shipment'];
        $url = route('transfer-hub.shipments.update', $shipment);

        // บันทึกการแก้ไข + เพิ่ม 2 รายการในครั้งเดียว
        $ok = $this->actingAs($user)->post($url, [
            'action' => 'save',
            'destination_factory_id' => $dest->id,
            'head_car_id' => $head->id,
            'trailer_car_id' => $trailer->id,
            'driver_id' => $user->id,
            'note' => 'แก้จากหน้ารายละเอียด',
            'shipment_date' => '2026-10-30',
            'add_transaction_ids' => [$txs[1]->id, $txs[2]->id],
        ]);
        $ok->assertRedirect();
        $ok->assertSessionHas('success');
        $fresh = $shipment->fresh();
        $this->assertSame((int) $dest->id, (int) $fresh->destination_factory_id);
        $this->assertSame((int) $head->id, (int) $fresh->head_car_id);
        $this->assertSame((int) $user->id, (int) $fresh->driver_id);
        $this->assertSame('แก้จากหน้ารายละเอียด', $fresh->note);
        $this->assertSame('2026-10-30', $fresh->shipment_date->toDateString());
        $this->assertSame(100.0, (float) $fresh->manifest_total_kg);
        $this->assertSame([], $fresh->departureBlockers());

        // เพิ่มรายการไม่ผ่าน (รายการที่ไม่อยู่ในคิวแล้ว) → ไม่บันทึกข้อมูลเที่ยวที่แก้ไว้ด้วย + เปิดโหมดแก้ไขค้าง
        $fail = $this->actingAs($user)->post($url, [
            'action' => 'save',
            'note' => 'ต้องไม่ถูกบันทึก',
            'add_transaction_ids' => [$txs[1]->id],
        ]);
        $fail->assertSessionHas('error');
        $fail->assertSessionHas('shipment_edit_open', true);
        $this->assertSame('แก้จากหน้ารายละเอียด', $shipment->fresh()->note);
        $this->assertSame(100.0, (float) $shipment->fresh()->manifest_total_kg);

        // ล้างปลายทางไม่ได้
        $noDest = $this->actingAs($user)->post($url, ['action' => 'save', 'destination_factory_id' => '']);
        $noDest->assertSessionHas('error');
        $this->assertSame((int) $dest->id, (int) $shipment->fresh()->destination_factory_id);
    }

    public function test_departed_shipment_can_edit_crew_but_not_add_items_or_change_date(): void
    {
        [$user, $hub, $txs] = $this->seedBatchContext([50.0, 30.0]);
        $trailer = $this->ensureCar('TR-G-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-G-'.Str::random(3), VehicleKind::Head10w);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางออกเดินทาง',
            'full_name' => 'ปลายทางออกเดินทาง',
            'can_dispose' => true,
        ]);
        $service = app(TransferHubService::class);
        $shipment = $service->forwardTransaction($txs[0], [
            'transfer_factory_id' => (int) $hub->id,
            'head_car_id' => (int) $head->id,
            'trailer_car_id' => (int) $trailer->id,
            'driver_id' => (int) $user->id,
            'destination_factory_id' => (int) $dest->id,
            'weight_kg' => 50.0,
        ], (int) $user->id)['shipment'];
        $this->assertTrue($service->markDeparted($shipment->fresh(), (int) $user->id)['ok']);
        $dateBefore = $shipment->fresh()->shipment_date->toDateString();

        // แก้หมายเหตุได้ แต่เพิ่มรายการไม่ได้ → ไม่บันทึกอะไรเลย
        $blocked = $this->actingAs($user)->post(route('transfer-hub.shipments.update', $shipment), [
            'action' => 'save',
            'note' => 'ไม่ควรถูกบันทึก',
            'add_transaction_ids' => [$txs[1]->id],
        ]);
        $blocked->assertSessionHas('error');
        $this->assertNotSame('ไม่ควรถูกบันทึก', $shipment->fresh()->note);
        $this->assertSame(0, TransferLoad::query()->where('transaction_id', $txs[1]->id)->count());

        $dateChange = $this->actingAs($user)->post(route('transfer-hub.shipments.update', $shipment), [
            'action' => 'save',
            'shipment_date' => '2026-12-31',
        ]);
        $dateChange->assertSessionHas('error');
        $this->assertSame($dateBefore, $shipment->fresh()->shipment_date->toDateString());

        $meta = $this->actingAs($user)->post(route('transfer-hub.shipments.update', $shipment), [
            'action' => 'save',
            'note' => 'แก้หมายเหตุหลังออกเดินทาง',
        ]);
        $meta->assertSessionHas('success');
        $this->assertSame('แก้หมายเหตุหลังออกเดินทาง', $shipment->fresh()->note);

        // หน้าแสดงปุ่มถึงปลายทางในโหมดดู และไม่ให้เพิ่มรายการ
        $page = $this->actingAs($user)->get(route('transfer-hub.shipments.show', $shipment));
        $page->assertOk();
        $page->assertSee('name="action" value="arrive"', false);
        $page->assertSee('เพิ่มรายการเข้าเที่ยวไม่ได้');
        $page->assertDontSee('name="add_transaction_ids[]"', false);
    }

    public function test_completed_shipment_is_read_only(): void
    {
        [$user, $hub, $txs] = $this->seedBatchContext([50.0]);
        $trailer = $this->ensureCar('TR-C-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-C-'.Str::random(3), VehicleKind::Head10w);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางปิดเที่ยว',
            'full_name' => 'ปลายทางปิดเที่ยว',
            'can_dispose' => true,
        ]);
        $service = app(TransferHubService::class);
        $shipment = $service->forwardTransaction($txs[0], [
            'transfer_factory_id' => (int) $hub->id,
            'head_car_id' => (int) $head->id,
            'trailer_car_id' => (int) $trailer->id,
            'driver_id' => (int) $user->id,
            'destination_factory_id' => (int) $dest->id,
            'weight_kg' => 50.0,
        ], (int) $user->id)['shipment'];
        $this->assertTrue($service->markDeparted($shipment->fresh(), (int) $user->id)['ok']);
        $this->assertTrue($service->completeWithNonWeights($shipment->fresh(), 0.0, 50.0, (int) $user->id, now()->toDateString())['ok']);

        $page = $this->actingAs($user)->get(route('transfer-hub.shipments.show', $shipment));
        $page->assertOk();
        $page->assertSee('รับมอบและปิดแล้ว — ดูได้อย่างเดียว');
        $page->assertDontSee('บันทึกการแก้ไข');
        $page->assertDontSee('shipmentCrewForm(', false);
        $page->assertDontSee('name="destination_factory_id"', false);

        $edit = $this->actingAs($user)->post(route('transfer-hub.shipments.update', $shipment), [
            'action' => 'save',
            'note' => 'ห้ามแก้',
        ]);
        $edit->assertSessionHas('error');
        $this->assertNotSame('ห้ามแก้', $shipment->fresh()->note);
    }

    public function test_forward_reuses_pending_load_without_creating_new_load(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 40.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        $role = Role::query()->create([
            'name' => 'Xfer Pending '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);

        // ถ่ายขึ้นรถแบบเดิม (ยังไม่ผูกเที่ยว) — ข้อมูลค้างจากขั้นตอนเก่า
        $trailer = $this->ensureCar('TR-P-'.Str::random(3), VehicleKind::Trailer);
        $loadResult = $service->createLoad($tx->fresh(), (int) $trailer->id, 40.0, (int) $user->id);
        $this->assertTrue($loadResult['ok'], $loadResult['message']);

        // รายการยังต้องโผล่ในแท็บรอขึ้นรถพร้อมป้ายสถานะ
        $yard = $this->actingAs($user)->get(route('transfer-hub.yard'));
        $yard->assertOk();
        $yard->assertSee((string) $tx->ref_no);
        $yard->assertSee('ขึ้นรถแล้ว รอผูกเที่ยว');

        // กดส่งต่อโดยไม่กรอกน้ำหนัก/พ่วง → ใช้รายการถ่ายขึ้นเดิม ผูกเข้าเที่ยวทันที
        $response = $this->actingAs($user)->post(route('transfer-hub.forward', $tx), [
            'transfer_factory_id' => $hub->id,
            'driver_id' => $user->id,
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame(1, TransferLoad::query()->where('transaction_id', $tx->id)->count(), 'ต้องไม่สร้างรายการถ่ายขึ้นซ้ำ');
        $load = TransferLoad::query()->where('transaction_id', $tx->id)->first();
        $this->assertNotNull($load->transfer_shipment_id);
        $shipment = TransferShipment::query()->find($load->transfer_shipment_id);
        $this->assertSame((int) $trailer->id, (int) $shipment->trailer_car_id);
        $this->assertSame(40.0, (float) $shipment->manifest_total_kg);
    }

    public function test_mobile_shipments_are_scoped_to_driver_and_list_items(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        $this->withoutMiddleware([
            EnsureMobileMaintenanceMode::class,
            EnsureMobileMenuAccess::class,
        ]);

        // $driver เป็นคนขับของเที่ยว, $officer เป็นคนสร้างเที่ยว, $outsider ไม่เกี่ยวข้อง
        [$driver, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 80.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $driver->id);

        $makeUser = fn (string $name) => User::query()->create([
            'uname' => $name.'_'.Str::random(5),
            'full_name' => $name,
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
        $officer = $makeUser('officer');
        $outsider = $makeUser('outsider');
        $admin = $makeUser('admin');
        $adminRole = Role::query()->create([
            'name' => 'Admin',
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $admin->roles()->attach($adminRole->id);

        $trailer = $this->ensureCar('TR-MB-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-MB-'.Str::random(3), VehicleKind::Head10w);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางมือถือ',
            'full_name' => 'ปลายทางมือถือ',
            'can_receive_transfer' => false,
            'can_dispose' => true,
        ]);

        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 80.0, (int) $driver->id);
        $this->assertTrue($load['ok'], $load['message']);

        $created = $service->createShipment(
            [(int) $load['load']->id],
            (int) $hub->id,
            (int) $dest->id,
            (int) $head->id,
            (int) $trailer->id,
            (int) $driver->id,
            null,
            (int) $officer->id,
            '98/69',
        );
        $this->assertTrue($created['ok'], $created['message']);
        $shipment = $created['shipment'];

        $list = fn (User $user) => $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile/transfer-hub/shipments')
            ->assertOk()
            ->json('data');

        // คนขับเห็นเที่ยวของตัวเอง พร้อมรายการเก็บขนที่ต้องส่งต่อ
        $driverRows = $list($driver);
        $this->assertCount(1, $driverRows);
        $this->assertSame($shipment->id, $driverRows[0]['shipment_id']);
        $this->assertCount(1, $driverRows[0]['items']);
        $this->assertSame($tx->ref_no, $driverRows[0]['items'][0]['ref_no']);
        $this->assertNotEmpty($driverRows[0]['items'][0]['hospital_name']);
        $this->assertSame(80.0, (float) $driverRows[0]['items'][0]['weight_kg']);

        // คนสร้างเที่ยวเห็นด้วย ส่วนคนที่ไม่เกี่ยวข้องไม่เห็นอะไร และผู้ดูแลระบบเห็นทุกเที่ยว
        $this->assertCount(1, $list($officer));
        $this->assertCount(0, $list($outsider));
        $this->assertCount(1, $list($admin));

        // อัปเดตเที่ยวของคนอื่นไม่ได้ (404) และข้อมูลไม่เปลี่ยน
        $this->actingAs($outsider, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/shipments/'.$shipment->id, ['action' => 'depart'])
            ->assertNotFound();
        $this->assertSame(TransferShipmentStatus::Draft, $shipment->fresh()->status);

        // คนขับของเที่ยวอัปเดตได้
        $this->actingAs($driver, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/shipments/'.$shipment->id, ['action' => 'save', 'note' => 'ทดสอบ'])
            ->assertOk();
        $this->assertSame('ทดสอบ', $shipment->fresh()->note);
    }

    public function test_home_next_action_summary_returns_driver_active_shipment(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$driver, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 45.5);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $driver->id);

        $outsider = User::query()->create([
            'uname' => 'other_'.Str::random(5),
            'full_name' => 'คนขับอื่น',
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);

        $trailer = $this->ensureCar('TR-NA-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-NA-'.Str::random(3), VehicleKind::Head10w);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางหน้าแรก',
            'full_name' => 'ปลายทางหน้าแรก',
            'can_receive_transfer' => false,
            'can_dispose' => true,
        ]);
        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 45.5, (int) $driver->id);
        $this->assertTrue($load['ok'], $load['message']);
        $created = $service->createShipment(
            [(int) $load['load']->id],
            (int) $hub->id,
            (int) $dest->id,
            (int) $head->id,
            (int) $trailer->id,
            (int) $driver->id,
            null,
            (int) $driver->id,
            '97/69',
        );
        $this->assertTrue($created['ok'], $created['message']);

        $summary = app(MobileHomeNextActionSummary::class);
        $notDone = ['total' => 3, 'in_progress' => 1, 'remaining' => 1];

        // คนขับเห็นเที่ยวที่ยังไม่ปิดของตัวเอง พร้อมข้อมูลที่การ์ดใช้
        $mine = $summary->forUser($driver, $notDone);
        $this->assertNotNull($mine['active_transfer_shipment']);
        $this->assertSame('draft', $mine['active_transfer_shipment']['status']);
        $this->assertSame('ปลายทางหน้าแรก', $mine['active_transfer_shipment']['destination']);
        $this->assertSame(1, $mine['active_transfer_shipment']['items_count']);
        $this->assertSame(45.5, $mine['active_transfer_shipment']['manifest_total_kg']);
        // งานวันนี้ยังไม่ครบ → ไม่ต้องนับอุปกรณ์ค้าง
        $this->assertNull($mine['end_day_pending_equipment']);

        // คนอื่นไม่เห็นเที่ยวนี้
        $this->assertNull($summary->forUser($outsider, $notDone)['active_transfer_shipment']);

        // ปิดเที่ยวแล้ว → ไม่แสดงบนหน้าแรก
        $shipment = $created['shipment'];
        $this->assertTrue($service->markDeparted($shipment, (int) $driver->id)['ok']);
        $this->assertTrue($service->completeWithNonWeights($shipment->fresh(), 20.0, 25.0, (int) $driver->id)['ok']);
        $this->assertNull($summary->forUser($driver, $notDone)['active_transfer_shipment']);
    }

    public function test_handover_opens_factory_visit_and_approval_closes_the_trip(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load') || ! SchemaCache::hasTable('tb_factory_visit')) {
            $this->markTestSkipped('transfer hub / factory visit tables not migrated');
        }

        $this->withoutMiddleware([
            EnsureMobileMaintenanceMode::class,
            EnsureMobileMenuAccess::class,
        ]);

        [$driver, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 80.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $driver->id);

        $makeUser = fn (string $name) => User::query()->create([
            'uname' => $name.'_'.Str::random(5),
            'full_name' => $name,
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
        $officer = $makeUser('officer');
        $outsider = $makeUser('outsider');

        $trailer = $this->ensureCar('TR-HO-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-HO-'.Str::random(3), VehicleKind::Head10w);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางส่งมอบ',
            'full_name' => 'ปลายทางส่งมอบ',
            'can_receive_transfer' => false,
            'can_dispose' => true,
        ]);
        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 80.0, (int) $driver->id);
        $this->assertTrue($load['ok'], $load['message']);
        $created = $service->createShipment(
            [(int) $load['load']->id],
            (int) $hub->id,
            (int) $dest->id,
            (int) $head->id,
            (int) $trailer->id,
            (int) $driver->id,
            null,
            (int) $officer->id,
            '96/69',
        );
        $this->assertTrue($created['ok'], $created['message']);
        $shipment = $created['shipment'];
        $url = '/api/mobile/transfer-hub/shipments/'.$shipment->id;

        // ยังไม่ออกเดินทาง → ส่งมอบไม่ได้
        $this->actingAs($driver, 'sanctum')->postJson($url.'/handover')->assertStatus(422);

        $this->assertTrue($service->markDeparted($shipment, (int) $driver->id)['ok']);

        // คนที่ไม่เกี่ยวข้องส่งมอบเที่ยวคนอื่นไม่ได้
        $this->actingAs($outsider, 'sanctum')->postJson($url.'/handover')->assertNotFound();

        // รายละเอียดเที่ยวสำหรับคนขับ
        $detail = $this->actingAs($driver, 'sanctum')->getJson($url)->assertOk()->json('data');
        $this->assertSame('departed', $detail['status']);
        $this->assertTrue($detail['can_handover']);
        $this->assertNull($detail['factory_visit']);
        $this->assertSame('ปลายทางส่งมอบ', $detail['destination']);
        $this->assertSame('ศูนย์พักทดสอบ', $detail['transfer_hub']);
        $this->assertCount(1, $detail['items']);

        // ส่งมอบ → เปิดรอบรับรถที่ปลายทาง: รถ = หัว, รายการ = ทั้งเที่ยว, เที่ยว = ถึงปลายทาง
        $first = $this->actingAs($driver, 'sanctum')->postJson($url.'/handover')->assertOk();
        $visitId = (int) $first->json('data.visit_id');
        $this->assertGreaterThan(0, $visitId);

        $shipment = $shipment->fresh();
        $this->assertSame(TransferShipmentStatus::Arrived, $shipment->status);
        $this->assertNotNull($shipment->arrived_at);
        $this->assertSame($visitId, (int) $shipment->factory_visit_id);

        $visit = FactoryVisit::query()->findOrFail($visitId);
        $this->assertSame((int) $head->id, (int) $visit->car_id);
        $this->assertSame((int) $dest->id, (int) $visit->factory_id);
        $this->assertSame((int) $driver->id, (int) $visit->driver_id);
        $this->assertSame([(int) $tx->id], $visit->visitTransactions()->pluck('transaction_id')->map(fn ($id) => (int) $id)->all());

        // กดซ้ำ → กลับเข้ารอบเดิม ไม่เปิดรอบใหม่
        $again = $this->actingAs($driver, 'sanctum')->postJson($url.'/handover')->assertOk();
        $this->assertSame($visitId, (int) $again->json('data.visit_id'));
        $this->assertSame(1, FactoryVisit::query()->where('car_id', $head->id)->count());

        // ระหว่างส่งมอบ ปิดเที่ยวด้วยการกรอก NON ไม่ได้
        $blocked = $service->completeWithNonWeights($shipment->fresh(), 40.0, 40.0, (int) $driver->id);
        $this->assertFalse($blocked['ok']);

        // ชั่งทั้งคัน (คนขับ): รถมีของ 120 → รถเปล่า 30 = สุทธิ 90 กก.
        $visit = app(FactoryWeighingService::class)->completeWeighing($visit, 120.0, 30.0, (int) $driver->id);
        $this->assertSame(90.0, (float) $visit->net_weight_kg);
        $this->assertNull($tx->fresh()->completed_at, 'ยังไม่ปิดรายการก่อนเจ้าหน้าที่อนุมัติ');
        $this->assertSame(TransferShipmentStatus::Arrived, $shipment->fresh()->status);
        $this->assertSame(FactoryVisitStatus::PENDING_APPROVAL, $visit->status);

        // งานคนขับจบแล้ว — ปุ่มส่งมอบปิด และการ์ดหน้าแรกไม่ยกเที่ยวนี้
        $afterWeigh = $this->actingAs($driver, 'sanctum')->getJson($url)->assertOk()->json('data');
        $this->assertFalse($afterWeigh['can_handover']);
        $this->assertSame(FactoryVisitStatus::PENDING_APPROVAL, $afterWeigh['factory_visit']['status']);
        $this->actingAs($driver, 'sanctum')->postJson($url.'/handover')->assertStatus(422);
        $homeSummary = app(MobileHomeNextActionSummary::class)->forUser(
            $driver,
            ['total' => 3, 'in_progress' => 1, 'remaining' => 1],
        );
        $this->assertNull($homeSummary['active_transfer_shipment']);

        // เจ้าหน้าที่โรงกำจัดปลายทางอนุมัติ + เซ็นชื่อ → ปิดรายการและเที่ยว
        $approved = app(FactoryApprovalService::class)->approve(
            $visit,
            null,
            (int) $officer->id,
            'เจ้าหน้าที่โรง',
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==',
        );
        $this->assertTrue($approved['ok'], $approved['message']);
        $this->assertSame(1, $approved['approved_count']);

        $this->assertNotNull($tx->fresh()->completed_at);
        $done = $shipment->fresh();
        $this->assertSame(TransferShipmentStatus::Completed, $done->status);
        $this->assertNotNull($done->completed_at);
        $this->assertSame(90.0, (float) $done->non_total_kg);
        $this->assertSame(10.0, (float) $done->diff_kg);
        $this->assertSame(0.125, (float) $done->diff_pct);
        $this->assertSame(FactoryVisitStatus::CLOSED, $visit->fresh()->status);

        // หลังปิด: รายละเอียดแสดงน้ำหนักที่ชั่งได้ และส่งมอบซ้ำไม่ได้
        $final = $this->actingAs($driver, 'sanctum')->getJson($url)->assertOk()->json('data');
        $this->assertFalse($final['can_handover']);
        $this->assertEquals(90.0, $final['factory_visit']['net_weight_kg']);
        $this->actingAs($driver, 'sanctum')->postJson($url.'/handover')->assertStatus(422);
    }

    public function test_trip_must_be_complete_at_creation_and_edit_and_incomplete_drafts_are_hidden_from_drivers(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        $this->withoutMiddleware([
            EnsureMobileMaintenanceMode::class,
            EnsureMobileMenuAccess::class,
        ]);

        [$driver, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 60.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $driver->id);
        $trailer = $this->ensureCar('TR-CP-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-CP-'.Str::random(3), VehicleKind::Head10w);
        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางครบถ้วน',
            'full_name' => 'ปลายทางครบถ้วน',
            'can_receive_transfer' => false,
            'can_dispose' => true,
        ]);

        // สร้างโดยไม่มีหัวรถ (หรือไม่มีพ่วง) → ปฏิเสธ ไม่สร้างเที่ยว
        foreach ([['head_car_id' => null, 'trailer_car_id' => (int) $trailer->id], ['head_car_id' => (int) $head->id, 'trailer_car_id' => null]] as $cars) {
            $result = $service->createShipmentWithItems([
                'destination_factory_id' => (int) $dest->id,
                'driver_id' => (int) $driver->id,
                'transaction_ids' => [(int) $tx->id],
            ] + $cars, (int) $driver->id);
            $this->assertFalse($result['ok']);
            $this->assertStringContainsString('หัวรถและพ่วง', $result['message']);
        }
        $this->assertSame(0, TransferShipment::query()->count());

        // ร่างที่ข้อมูลไม่ครบ (เช่น สร้างจากทางเก่า/แก้ข้อมูลในฐานข้อมูล) ต้องไม่โผล่ในรายการของคนขับ
        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 60.0, (int) $driver->id);
        $this->assertTrue($load['ok'], $load['message']);
        $created = $service->createShipment(
            [(int) $load['load']->id],
            (int) $hub->id,
            (int) $dest->id,
            (int) $head->id,
            (int) $trailer->id,
            (int) $driver->id,
            null,
            (int) $driver->id,
            '95/69',
        );
        $this->assertTrue($created['ok'], $created['message']);
        $shipment = $created['shipment'];
        $list = fn () => $this->actingAs($driver, 'sanctum')->getJson('/api/mobile/transfer-hub/shipments')->assertOk()->json('data');

        $this->assertCount(1, $list());

        TransferShipment::query()->whereKey($shipment->id)->update(['trailer_car_id' => null]);
        $this->assertCount(0, $list(), 'ร่างที่ไม่มีพ่วงต้องไม่แสดงให้คนขับ');

        TransferShipment::query()->whereKey($shipment->id)->update(['trailer_car_id' => $trailer->id, 'driver_id' => null]);
        $this->assertCount(0, $list(), 'ร่างที่ไม่มีคนขับต้องไม่แสดง (และคนขับก็ไม่ใช่เจ้าของเที่ยวแล้ว)');

        TransferShipment::query()->whereKey($shipment->id)->update(['driver_id' => $driver->id]);
        $this->assertCount(1, $list());

        // แก้ไขร่างแล้วล้างพ่วงออกไม่ได้ — ต้องยังครบพร้อมออกเดินทาง
        $edit = $service->saveShipmentEdit($shipment->fresh(), (int) $driver->id, ['trailer_car_id' => 0]);
        $this->assertFalse($edit['ok']);
        $this->assertStringContainsString('หัวและพ่วง', $edit['message']);
        $this->assertSame((int) $trailer->id, (int) $shipment->fresh()->trailer_car_id);
    }

    public function test_transaction_detail_shows_transfer_chain_and_linkage(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        [$user, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 40.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $user->id);

        $role = Role::query()->create([
            'name' => 'Xfer Detail '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);

        $suffix = Str::random(4);
        $trailer = $this->ensureCar('TR-X-'.$suffix, VehicleKind::Trailer);
        $destination = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ศูนย์กำจัดเชื่อมโยง '.$suffix,
            'full_name' => 'ศูนย์กำจัดเชื่อมโยง '.$suffix,
            'can_dispose' => true,
        ]);

        $forward = $service->forwardTransaction($tx->fresh(), [
            'transfer_factory_id' => $hub->id,
            'trailer_car_id' => $trailer->id,
            'head_car_id' => null,
            'driver_id' => $user->id,
            'destination_factory_id' => $destination->id,
            'weight_kg' => 40.0,
        ], (int) $user->id);
        $this->assertTrue($forward['ok'], $forward['message']);
        $shipment = $forward['shipment'];

        $response = $this->actingAs($user)->get(route('transactions.show', $tx));
        $response->assertOk();
        $response->assertSee('การส่งต่อไปศูนย์กำจัด');
        $response->assertSee('ศูนย์พักทดสอบ');
        $response->assertSee('ศูนย์กำจัดเชื่อมโยง '.$suffix);
        $response->assertSee((string) $shipment->trip_label);
        $response->assertSee('href="'.route('transfer-hub.shipments.show', $shipment).'"', false);
        $response->assertSee($trailer->car_no);
        $response->assertSee('Transfer Tester');
        $response->assertSee('ร่าง / รอออก');
        $response->assertSee('40.00');

        // รายการขนส่งตรงต้องไม่แสดงแผงการส่งต่อ
        $tx->forceFill(['delivery_mode' => 'direct'])->save();
        $directResponse = $this->actingAs($user)->get(route('transactions.show', $tx));
        $directResponse->assertOk();
        $directResponse->assertDontSee('การส่งต่อไปศูนย์กำจัด');
    }

    /**
     * @return array{0: User, 1: Transaction, 2: Factory}
     */
    public function test_mobile_yard_queue_and_loads_show_only_officer_work_routes(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }
        $this->withoutMiddleware([EnsureMobileMaintenanceMode::class, EnsureMobileMenuAccess::class]);

        [, $routeA, $routeB] = $this->scopeRoutes();
        $service = app(TransferHubService::class);

        [$seed, $txIn] = $this->seedViaTransferTransaction(manifestKg: 40.0);
        $service->receiveAtHub($txIn, (int) $seed->id);
        $txIn->route_parent_zone_id = $routeA->id;
        $txIn->save();

        [, $txOut, $hub] = $this->seedViaTransferTransaction(manifestKg: 25.0);
        $service->receiveAtHub($txOut, (int) $seed->id, (int) $hub->id);
        $txOut->route_parent_zone_id = $routeB->id;
        $txOut->save();

        $head = $this->ensureCar('HD-Y-'.Str::random(3), VehicleKind::Head10w);
        $loadIn = $service->createLoad($txIn->fresh(), (int) $head->id, 20.0, (int) $seed->id);
        $loadOut = $service->createLoad($txOut->fresh(), (int) $head->id, 10.0, (int) $seed->id);
        $this->assertTrue($loadIn['ok'] && $loadOut['ok']);

        $queue = fn (User $user) => $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile/transfer-hub/yard-queue')
            ->assertOk()
            ->json('data');

        // เจ้าหน้าที่สายงาน A เห็นเฉพาะรายการสายงานตัวเอง
        $officerQueue = $queue($this->makeRouteUser('mb_officer', $routeA));
        $this->assertContains($txIn->id, array_column($officerQueue['yard'], 'transaction_id'));
        $this->assertNotContains($txOut->id, array_column($officerQueue['yard'], 'transaction_id'));
        $this->assertContains($loadIn['load']->id, array_column($officerQueue['unassigned_loads'], 'load_id'));
        $this->assertNotContains($loadOut['load']->id, array_column($officerQueue['unassigned_loads'], 'load_id'));

        // Super Admin ยังเห็นทุกสาย
        $adminQueue = $queue($this->makeRouteUser('mb_admin', $routeA, admin: true));
        $this->assertContains($txIn->id, array_column($adminQueue['yard'], 'transaction_id'));
        $this->assertContains($txOut->id, array_column($adminQueue['yard'], 'transaction_id'));
    }

    public function test_mobile_receive_and_load_are_blocked_outside_officer_work_route(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }
        $this->withoutMiddleware([EnsureMobileMaintenanceMode::class, EnsureMobileMenuAccess::class]);

        [, $routeA, $routeB] = $this->scopeRoutes();
        $service = app(TransferHubService::class);
        $officer = $this->makeRouteUser('mb_officer2', $routeA);
        $head = $this->ensureCar('HD-R-'.Str::random(3), VehicleKind::Head10w);

        // รับเข้าศูนย์พักนอกสายงาน → ปฏิเสธ และยังไม่ถูกบันทึก
        [$seed, $txOut] = $this->seedViaTransferTransaction(manifestKg: 25.0);
        $txOut->route_parent_zone_id = $routeB->id;
        $txOut->save();
        $this->actingAs($officer, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/receive', ['transaction_id' => $txOut->id])
            ->assertStatus(422)
            ->assertJsonPath('fnsuccess', 'false');
        $this->assertNull($txOut->fresh()->hub_received_at);

        // ถ่ายขึ้นรถของรายการนอกสายงาน → ปฏิเสธ และไม่มี load
        $service->receiveAtHub($txOut->fresh(), (int) $seed->id);
        $this->actingAs($officer, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/loads', [
                'transaction_id' => $txOut->id,
                'loaded_onto_car_id' => $head->id,
                'weight_kg' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonPath('fnsuccess', 'false');
        $this->assertSame(0, TransferLoad::query()->where('transaction_id', $txOut->id)->count());

        // รายการในสายงานของตัวเอง → ทำได้ตามปกติ
        [, $txIn] = $this->seedViaTransferTransaction(manifestKg: 25.0);
        $txIn->route_parent_zone_id = $routeA->id;
        $txIn->save();
        $this->actingAs($officer, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/receive', ['transaction_id' => $txIn->id])
            ->assertOk()
            ->assertJsonPath('fnsuccess', 'true');
        $this->actingAs($officer, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/loads', [
                'transaction_id' => $txIn->id,
                'loaded_onto_car_id' => $head->id,
                'weight_kg' => 10,
            ])
            ->assertOk();
    }

    public function test_mobile_yard_queue_sends_thai_vehicle_kind_labels(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }
        $this->withoutMiddleware([EnsureMobileMaintenanceMode::class, EnsureMobileMenuAccess::class]);

        [$seed, $tx] = $this->seedViaTransferTransaction(manifestKg: 40.0);
        $service = app(TransferHubService::class);
        $service->receiveAtHub($tx, (int) $seed->id);
        $head = $this->ensureCar('HD-L-'.Str::random(3), VehicleKind::Head10w);
        $this->assertTrue($service->createLoad($tx->fresh(), (int) $head->id, 20.0, (int) $seed->id)['ok']);

        $queue = $this->actingAs($seed, 'sanctum')
            ->getJson('/api/mobile/transfer-hub/yard-queue')
            ->assertOk()
            ->json('data');

        $car = collect($queue['cars'])->firstWhere('car_no', $head->car_no);
        $this->assertSame('head_10w', $car['vehicle_kind']);
        $this->assertSame('สิบล้อ', $car['vehicle_kind_label']);

        $load = collect($queue['unassigned_loads'])->firstWhere('car_no', $head->car_no);
        $this->assertSame('สิบล้อ', $load['vehicle_kind_label']);
    }

    public function test_mobile_shipment_rejects_crew_outside_destination_region(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }
        $this->withoutMiddleware([EnsureMobileMaintenanceMode::class, EnsureMobileMenuAccess::class]);

        [$regionA, $routeA, $routeB] = $this->scopeRoutes();
        $service = app(TransferHubService::class);

        [$seed, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 40.0);
        $service->receiveAtHub($tx, (int) $seed->id);
        $tx->route_parent_zone_id = $routeA->id;
        $tx->save();

        $officer = $this->makeRouteUser('mb_officer3', $routeA);
        $driverA = $this->makeRouteUser('mb_driver_a', $routeA);
        $driverB = $this->makeRouteUser('mb_driver_b', $routeB);

        $trailer = $this->ensureCar('TR-M-'.Str::random(3), VehicleKind::Trailer);
        $trailer->parentZones()->attach($routeA->id);
        $head = $this->ensureCar('HD-M-'.Str::random(3), VehicleKind::Head10w);
        $head->parentZones()->attach($routeA->id);

        $dest = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ปลายทางมือถือ '.Str::random(3),
            'full_name' => 'ปลายทางมือถือ '.Str::random(3),
            'can_dispose' => true,
            'parent_zone_id' => $regionA->id,
        ]);

        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 40.0, (int) $officer->id);
        $this->assertTrue($load['ok'], $load['message']);

        $payload = fn (int $driverId) => [
            'transfer_factory_id' => $hub->id,
            'destination_factory_id' => $dest->id,
            'driver_id' => $driverId,
            'head_car_id' => $head->id,
            'trailer_car_id' => $trailer->id,
            'load_ids' => [$load['load']->id],
        ];

        // คนขับนอกภูมิภาคของโรงกำจัด → สร้างเที่ยวไม่ได้ และรายการยังว่าง
        $this->actingAs($officer, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/shipments', $payload((int) $driverB->id))
            ->assertStatus(422)
            ->assertJsonPath('fnsuccess', 'false');
        $this->assertSame(0, TransferShipment::query()->count());

        // คนขับในภูมิภาคเดียวกัน → สร้างได้
        $created = $this->actingAs($officer, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/shipments', $payload((int) $driverA->id))
            ->assertOk()
            ->json('data');
        $shipmentId = (int) $created['shipment_id'];

        // แก้เปลี่ยนเป็นคนขับนอกภูมิภาคผ่านมือถือ → ปฏิเสธ คนขับเดิมไม่เปลี่ยน
        $this->actingAs($officer, 'sanctum')
            ->postJson('/api/mobile/transfer-hub/shipments/'.$shipmentId, [
                'action' => 'save',
                'driver_id' => $driverB->id,
            ])
            ->assertStatus(422);
        $this->assertSame((int) $driverA->id, (int) TransferShipment::query()->findOrFail($shipmentId)->driver_id);
    }

    public function test_via_transfer_store_without_destination_does_not_crash(): void
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'delivery_mode')) {
            $this->markTestSkipped('delivery_mode column missing');
        }

        $suffix = Str::random(4);
        $region = ParentZone::query()->create([
            'inactive' => 0,
            'parent_id' => null,
            'parent_zone_name' => 'ภาคทดสอบ '.$suffix,
        ]);
        $route = ParentZone::query()->create([
            'inactive' => 0,
            'parent_id' => $region->id,
            'parent_zone_name' => 'สายทดสอบ '.$suffix,
        ]);
        $officer = $this->makeRouteUser('store_via', $route);
        $hospital = Hospital::query()->create([
            'inactive' => 0,
            'hospital_name' => 'รพ.ทดสอบบันทึก '.$suffix,
            'parent_zone_id' => $route->id,
        ]);
        $hub = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ศูนย์พัก '.$suffix,
            'full_name' => 'ศูนย์พัก '.$suffix,
            'parent_zone_id' => $route->id,
            'can_receive_transfer' => true,
            'can_dispose' => true,
        ]);
        $wasteType = WasteType::query()->create([
            'inactive' => 0,
            'waste_name' => 'ขยะทดสอบ '.$suffix,
        ]);

        $response = $this->actingAs($officer)->post(route('transactions.store'), [
            'doc_date' => now()->toDateString(),
            'route_parent_zone_id' => $route->id,
            'hospital_id' => $hospital->id,
            'delivery_mode' => 'via_transfer',
            'transfer_factory_id' => $hub->id,
            'driver_id' => $officer->id,
            'waste_type_id' => $wasteType->id,
            'tankcar' => 'N',
            'qty' => 0,
            'trip_no' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $tx = Transaction::query()->where('hospital_id', $hospital->id)->first();
        $this->assertNotNull($tx);
        $this->assertNull($tx->factory_id);
        $this->assertSame((int) $hub->id, (int) $tx->transfer_factory_id);

        $this->actingAs($officer)
            ->get(route('transactions.show', $tx))
            ->assertOk()
            ->assertSee('ยังไม่ระบุ — ระบุตอนสร้างรายการส่งต่อ', false);
    }

    public function test_via_transfer_create_ignores_destination_and_shipment_overwrites_it(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        $guard = app(TransactionWriteGuard::class);
        $request = Request::create('/', 'POST', [
            'delivery_mode' => 'via_transfer',
            'factory_id' => 99,
            'hospital_id' => 1,
            'driver_id' => 1,
            'waste_type_id' => 1,
            'tankcar' => 'N',
        ]);
        $payload = $guard->transactionPayloadFromRequest($request);
        $this->assertNull($payload['factory_id']);

        $service = app(TransferHubService::class);
        [$collector, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 30.0);
        $service->receiveAtHub($tx, (int) $collector->id);
        $oldDestination = Factory::query()->create([
            'inactive' => 0, 'shot_name' => 'ปลายทางเดิม', 'full_name' => 'ปลายทางเดิม', 'can_dispose' => true,
        ]);
        $tx->factory_id = $oldDestination->id;
        $tx->doc_date = now()->subDay()->toDateString();
        $tx->save();

        $haul = User::query()->create([
            'uname' => 'haul_'.Str::random(5), 'full_name' => 'คนขับส่งต่อ',
            'email' => Str::random(8).'@example.com', 'password' => bcrypt('password'), 'inactive' => 0,
        ]);
        $destination = Factory::query()->create([
            'inactive' => 0, 'shot_name' => 'ปลายทางเที่ยว', 'full_name' => 'ปลายทางเที่ยว', 'can_dispose' => true,
        ]);
        $trailer = $this->ensureCar('TR-OW-'.Str::random(3), VehicleKind::Trailer);
        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 30.0, (int) $haul->id);
        $this->assertTrue($load['ok'], $load['message']);

        $created = $service->createShipment(
            [(int) $load['load']->id], (int) $hub->id, (int) $destination->id,
            null, (int) $trailer->id, (int) $haul->id, null, (int) $haul->id,
        );
        $this->assertTrue($created['ok'], $created['message']);
        $this->assertSame((int) $destination->id, (int) $tx->fresh()->factory_id);
    }

    public function test_transfer_crew_must_be_free_for_the_whole_shipment_date(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        $service = app(TransferHubService::class);
        [$collector, $tx, $hub] = $this->seedViaTransferTransaction(manifestKg: 20.0);
        $service->receiveAtHub($tx, (int) $collector->id);
        $tx->doc_date = now()->toDateString();
        $tx->save();

        $destination = Factory::query()->create([
            'inactive' => 0, 'shot_name' => 'ปลายทางคิว', 'full_name' => 'ปลายทางคิว', 'can_dispose' => true,
        ]);
        $trailer = $this->ensureCar('TR-Q-'.Str::random(3), VehicleKind::Trailer);
        $head = $this->ensureCar('HD-Q-'.Str::random(3), VehicleKind::Head10w);
        $load = $service->createLoad($tx->fresh(), (int) $trailer->id, 20.0, (int) $collector->id);
        $this->assertTrue($load['ok'], $load['message']);

        $blocked = $service->createShipment(
            [(int) $load['load']->id], (int) $hub->id, (int) $destination->id,
            (int) $head->id, (int) $trailer->id, (int) $collector->id, null, (int) $collector->id,
        );
        $this->assertFalse($blocked['ok']);
        $this->assertStringContainsString('คิวเก็บขน', $blocked['message']);
        $this->assertSame(0, TransferShipment::query()->count());

        [$haul, $txFree, $hubFree] = $this->seedViaTransferTransaction(manifestKg: 20.0);
        $service->receiveAtHub($txFree, (int) $haul->id);
        $trailerFree = $this->ensureCar('TR-F-'.Str::random(3), VehicleKind::Trailer);
        $headFree = $this->ensureCar('HD-F-'.Str::random(3), VehicleKind::Head10w);
        $loadFree = $service->createLoad($txFree->fresh(), (int) $trailerFree->id, 20.0, (int) $haul->id);
        $created = $service->createShipment(
            [(int) $loadFree['load']->id], (int) $hubFree->id, (int) $destination->id,
            (int) $headFree->id, (int) $trailerFree->id, (int) $haul->id, null, (int) $haul->id,
        );
        $this->assertTrue($created['ok'], $created['message']);

        $again = $service->createShipment(
            [(int) $load['load']->id], (int) $hub->id, (int) $destination->id,
            (int) $head->id, (int) $trailer->id, (int) $haul->id, null, (int) $haul->id,
        );
        $this->assertFalse($again['ok']);
        $this->assertStringContainsString('คิว', $again['message']);
    }

    public function test_collection_form_defers_destination_and_schedule_endpoint_lists_busy_crew(): void
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            $this->markTestSkipped('transfer hub tables not migrated');
        }

        $user = $this->makeRouteUser('ui_officer');
        $create = $this->actingAs($user)->get(route('transactions.create'));
        $create->assertOk();
        $create->assertSee('destination_factory_deferred', false);
        $create->assertSee('ไม่ได้เลือกโรงกำจัดปลายทางตรงนี้', false);
        $create->assertSee('สร้างรายการซ้ำล่วงหน้า', false);
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($create->getContent());
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//*[@id="hospital_workflow_block"]//*[@id="recurrence_block"]')->length);
        $this->assertSame(1, $xpath->query('//*[@id="recurrence_block"]')->length);

        $shipment = $this->actingAs($user)->get(route('transfer-hub.shipments.create'));
        $shipment->assertOk();
        $shipment->assertSee('ว่างในวันที่ส่งต่อ', false);
        $shipment->assertSee('scheduleUrl', false);

        [$collector, $tx] = $this->seedViaTransferTransaction();
        $tx->doc_date = now()->toDateString();
        $tx->save();

        $schedule = $this->actingAs($user)->getJson(route('transfer-hub.schedule', ['date' => now()->toDateString()]));
        $schedule->assertOk();
        $this->assertContains((int) $collector->id, $schedule->json('driver_ids'));
    }

    /** @return array{0: ParentZone, 1: ParentZone, 2: ParentZone} [ภาค A, สายงาน A (ในภาค A), สายงาน B (ภาคอื่น)] */
    private function scopeRoutes(): array
    {
        $suffix = Str::random(4);
        $regionA = ParentZone::query()->create(['inactive' => 0, 'parent_id' => null, 'parent_zone_name' => 'ภาคสายงาน '.$suffix]);
        $routeA = ParentZone::query()->create(['inactive' => 0, 'parent_id' => $regionA->id, 'parent_zone_name' => 'สายงาน A '.$suffix]);
        $regionB = ParentZone::query()->create(['inactive' => 0, 'parent_id' => null, 'parent_zone_name' => 'ภาค B '.$suffix]);
        $routeB = ParentZone::query()->create(['inactive' => 0, 'parent_id' => $regionB->id, 'parent_zone_name' => 'สายงาน B '.$suffix]);

        return [$regionA, $routeA, $routeB];
    }

    /** ผู้ใช้สำหรับทดสอบ: ผูกสายงาน (ถ้ามี) และเป็น Admin หรือเจ้าหน้าที่ทั่วไป */
    private function makeRouteUser(string $tag, ?ParentZone $route = null, bool $admin = false): User
    {
        $user = User::query()->create([
            'uname' => $tag.'_'.Str::random(5),
            'full_name' => $tag,
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);
        $role = Role::query()->create([
            'name' => $admin ? 'Admin' : 'Mobile Route Officer '.Str::random(4),
            'inactive' => 0,
            'hierarchy_level' => 1000,
            'web_permissions' => ['transactions' => true],
        ]);
        $user->roles()->attach($role->id);
        if ($route !== null) {
            $user->workRoutes()->attach($route->id);
        }

        return $user;
    }

    private function seedViaTransferTransaction(float $manifestKg = 10.0): array
    {
        $user = User::query()->create([
            'uname' => 'xfer_'.Str::random(6),
            'full_name' => 'Transfer Tester',
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'inactive' => 0,
        ]);

        $hospital = Hospital::query()->create([
            'inactive' => 0,
            'hospital_name' => 'รพ.ทดสอบพัก '.Str::random(4),
        ]);

        $hub = Factory::query()->create([
            'inactive' => 0,
            'shot_name' => 'ศูนย์พักทดสอบ',
            'full_name' => 'ศูนย์พักทดสอบ',
            'can_receive_transfer' => true,
            'can_dispose' => true,
        ]);

        $car = $this->ensureCar('COL-'.Str::random(4), VehicleKind::Truck6w);
        $wasteTypeId = (int) (WasteType::query()->value('id') ?: WasteType::query()->create([
            'inactive' => 0,
            'waste_name' => 'ขยะติดเชื้อทดสอบ',
        ])->id);

        $tx = Transaction::query()->create([
            'inactive' => 0,
            // คนเก็บกับคนขับส่งต่อเป็นคนละวัน — วันเดียวกันถือว่ามีคิวแล้ว
            'doc_date' => now()->subDay()->toDateString(),
            'hospital_id' => $hospital->id,
            'factory_id' => null,
            'delivery_mode' => 'via_transfer',
            'transfer_factory_id' => $hub->id,
            'driver_id' => $user->id,
            'car_id' => $car->id,
            'waste_type_id' => $wasteTypeId,
            'created_by' => $user->id,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'time_out' => '090000',
            'hospital_checked_out_at' => now(),
            'checked_in_at' => now()->subHour(),
        ]);

        TransactionDtl::query()->create([
            'transaction_id' => $tx->id,
            'inactive' => 0,
            'seq' => 1,
            'waste_type_id' => $wasteTypeId,
            'qr_id' => 0,
            'waste_weight' => $manifestKg,
            'tank_weight' => 0,
            'tank_waste_weight' => $manifestKg,
        ]);

        return [$user, $tx->fresh(), $hub->fresh()];
    }

    private function ensureCar(string $carNo, VehicleKind $kind): Car
    {
        $car = Car::query()->create([
            'inactive' => 0,
            'car_no' => $carNo,
            'vehicle_kind' => $kind->value,
        ]);

        return $car;
    }
}
