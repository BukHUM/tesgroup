<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileCheckinGateService;
use App\Services\Mobile\MobileDeparturePrerequisiteService;
use App\Services\Mobile\MobileEndDayCheckoutService;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Tests\TestCase;

class MobileDeparturePrerequisiteServiceTest extends TestCase
{
    public function test_all_requirements_met_allows_departure(): void
    {
        $config = $this->createMock(MobileRemoteConfigService::class);
        $config->method('requireEmployeeBeforeDeparture')->willReturn(true);
        $config->method('requireCarBeforeDeparture')->willReturn(true);
        $config->method('requireEquipmentBeforeDeparture')->willReturn(false);
        $config->method('requireTankOnTruckBeforeDepartureForDriver')->willReturn(false);

        $gate = $this->createMock(MobileCheckinGateService::class);
        $gate->method('evaluateForUser')->willReturn(['needs_checkin' => false]);

        $endDay = $this->createMock(MobileEndDayCheckoutService::class);
        $endDay->method('pendingShiftEntities')->willReturn(collect([
            ['checkin_type' => 'car', 'user_id' => 9, 'name' => 'รถ 1'],
        ]));

        $service = new MobileDeparturePrerequisiteService($config, $gate, $endDay);

        $status = $service->statusForDriver(5);

        $this->assertTrue($status['can_depart']);
        $this->assertSame([], $status['missing']);
    }

    public function test_missing_car_blocks_departure(): void
    {
        $config = $this->createMock(MobileRemoteConfigService::class);
        $config->method('requireEmployeeBeforeDeparture')->willReturn(false);
        $config->method('requireCarBeforeDeparture')->willReturn(true);
        $config->method('requireEquipmentBeforeDeparture')->willReturn(false);
        $config->method('requireTankOnTruckBeforeDepartureForDriver')->willReturn(false);

        $gate = $this->createMock(MobileCheckinGateService::class);
        $endDay = $this->createMock(MobileEndDayCheckoutService::class);
        $endDay->method('pendingShiftEntities')->willReturn(collect());

        $service = new MobileDeparturePrerequisiteService($config, $gate, $endDay);
        $status = $service->statusForDriver(5);

        $this->assertFalse($status['can_depart']);
        $this->assertSame('car', $status['missing'][0]['code']);
    }

    public function test_block_message_lists_missing_items(): void
    {
        $config = $this->createMock(MobileRemoteConfigService::class);
        $config->method('requireEmployeeBeforeDeparture')->willReturn(true);
        $config->method('requireCarBeforeDeparture')->willReturn(true);
        $config->method('requireEquipmentBeforeDeparture')->willReturn(true);
        $config->method('requireTankOnTruckBeforeDepartureForDriver')->willReturn(false);

        $gate = $this->createMock(MobileCheckinGateService::class);
        $gate->method('evaluateForUser')->willReturn(['needs_checkin' => true]);

        $endDay = $this->createMock(MobileEndDayCheckoutService::class);
        $endDay->method('pendingShiftEntities')->willReturn(collect());

        $service = new MobileDeparturePrerequisiteService($config, $gate, $endDay);
        $message = $service->blockMessageForDriver(5);

        $this->assertNotNull($message);
        $this->assertStringContainsString('สแกนบัตรพนักงาน', $message);
        $this->assertStringContainsString('สแกนรถ', $message);
        $this->assertStringContainsString('สแกนอุปกรณ์', $message);
    }

    public function test_bag_waste_route_skips_tank_requirement(): void
    {
        $config = $this->createMock(MobileRemoteConfigService::class);
        $config->method('requireEmployeeBeforeDeparture')->willReturn(false);
        $config->method('requireCarBeforeDeparture')->willReturn(false);
        $config->method('requireEquipmentBeforeDeparture')->willReturn(false);
        $config->method('requireTankOnTruckBeforeDepartureForDriver')->willReturn(false);

        $gate = $this->createMock(MobileCheckinGateService::class);
        $endDay = $this->createMock(MobileEndDayCheckoutService::class);
        $endDay->method('pendingShiftEntities')->willReturn(collect());

        $service = new MobileDeparturePrerequisiteService($config, $gate, $endDay);
        $status = $service->statusForDriver(5);

        $this->assertTrue($status['can_depart']);
        $this->assertFalse($status['requirements']['tank_on_truck']);
        $this->assertSame([], $status['missing']);
    }

    public function test_leftover_prepare_tank_on_checked_in_car_satisfies_tank_requirement(): void
    {
        $this->createDepartureScanTables();

        $driverId = 501;
        $carId = 88;
        $now = now();

        DB::table('tb_checkin')->insert([
            'inactive' => 0,
            'user_id' => $carId,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_no_scan')->insert([
            'qr_id' => 1,
            'qr' => 'TANK-LEFT',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => $carId,
            'update_by' => 999,
            'inactive' => 0,
            'created_at' => $now->copy()->subDay(),
            'updated_at' => $now->copy()->subDay(),
        ]);

        $status = $this->departureServiceForTankTests()->statusForDriver($driverId);

        $this->assertTrue($status['can_depart']);
        $this->assertSame([], $status['missing']);
    }

    public function test_yesterday_tank_on_other_car_does_not_satisfy_requirement(): void
    {
        $this->createDepartureScanTables();

        $driverId = 502;
        $now = now();

        DB::table('tb_checkin')->insert([
            'inactive' => 0,
            'user_id' => 77,
            'checkin_type' => 'car',
            'shift_direction' => 'in',
            'update_by' => $driverId,
            'checkin_datetime' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_no_scan')->insert([
            'qr_id' => 2,
            'qr' => 'TANK-OTHER',
            'tn_id' => -1,
            'dt_group' => 'car',
            'group_id' => 99,
            'update_by' => $driverId,
            'inactive' => 0,
            'created_at' => $now->copy()->subDay(),
            'updated_at' => $now->copy()->subDay(),
        ]);

        $status = $this->departureServiceForTankTests()->statusForDriver($driverId);

        $this->assertFalse($status['can_depart']);
        $this->assertSame('tank_on_truck', $status['missing'][0]['code']);
    }

    private function departureServiceForTankTests(): MobileDeparturePrerequisiteService
    {
        $config = $this->createMock(MobileRemoteConfigService::class);
        $config->method('requireEmployeeBeforeDeparture')->willReturn(false);
        $config->method('requireCarBeforeDeparture')->willReturn(true);
        $config->method('requireEquipmentBeforeDeparture')->willReturn(false);
        $config->method('requireTankOnTruckBeforeDepartureForDriver')->willReturn(true);

        $gate = $this->createMock(MobileCheckinGateService::class);

        return new MobileDeparturePrerequisiteService(
            $config,
            $gate,
            app(MobileEndDayCheckoutService::class),
        );
    }

    private function createDepartureScanTables(): void
    {
        Schema::dropIfExists('tb_checkin');
        Schema::dropIfExists('tb_tank_no_scan');

        Schema::create('tb_checkin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('checkin_type', 20)->default('emp');
            $table->string('shift_direction', 10)->default('in');
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->string('note')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamp('checkin_datetime')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_no_scan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('qr_id')->nullable();
            $table->string('qr');
            $table->integer('tn_id')->default(-1);
            $table->string('dt_group', 10);
            $table->unsignedBigInteger('group_id')->nullable();
            $table->unsignedBigInteger('update_by')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        SchemaCache::reset();
    }
}
