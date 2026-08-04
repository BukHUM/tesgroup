<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileCheckinGateService;
use App\Services\Mobile\MobileDeparturePrerequisiteService;
use App\Services\Mobile\MobileEndDayCheckoutService;
use App\Services\Mobile\MobileRemoteConfigService;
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
}
