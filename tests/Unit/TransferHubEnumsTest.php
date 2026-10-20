<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\DeliveryMode;
use App\Enums\TransferShipmentStatus;
use App\Enums\VehicleKind;
use PHPUnit\Framework\TestCase;

final class TransferHubEnumsTest extends TestCase
{
    public function test_delivery_mode_values(): void
    {
        $this->assertSame(['direct', 'via_transfer'], DeliveryMode::values());
        $this->assertSame('พักที่ศูนย์ขนถ่าย', DeliveryMode::ViaTransfer->label());
    }

    public function test_vehicle_kind_labels(): void
    {
        $this->assertTrue(VehicleKind::Trailer->canReceiveTransferLoad());
        $this->assertSame(
            ['pickup', 'truck_4w', 'truck_6w', 'head_10w', 'head', 'trailer', 'truck'],
            VehicleKind::values(),
        );
        $this->assertSame('กระบะ', VehicleKind::Pickup->label());
        $this->assertSame('บรรทุก 4 ล้อ', VehicleKind::Truck4w->label());
        $this->assertSame('บรรทุก 6 ล้อ', VehicleKind::Truck6w->label());
        $this->assertSame('สิบล้อ', VehicleKind::Head10w->label());
        $this->assertSame('หัวพ่วง', VehicleKind::Head->label());
        $this->assertSame('ตัวพ่วง', VehicleKind::Trailer->label());
        $this->assertSame('รถทั่วไป', VehicleKind::Truck->label());
    }

    public function test_vehicle_kind_head_and_trailer_grouping(): void
    {
        $this->assertTrue(VehicleKind::Head->countsAsHead());
        $this->assertTrue(VehicleKind::Head10w->countsAsHead());
        $this->assertFalse(VehicleKind::Trailer->countsAsHead());
        $this->assertFalse(VehicleKind::Pickup->countsAsHead());
        $this->assertTrue(VehicleKind::Trailer->isTrailer());
        $this->assertFalse(VehicleKind::Head->isTrailer());
        $this->assertSame(['head', 'head_10w'], VehicleKind::headGroupValues());
        $this->assertSame(['trailer'], VehicleKind::trailerGroupValues());
        $this->assertSame(VehicleKind::Head, VehicleKind::tryFromValue('head'));
        $this->assertNull(VehicleKind::tryFromValue('unknown'));
        $this->assertNull(VehicleKind::tryFromValue(null));
    }

    public function test_shipment_status_destination_rules(): void
    {
        $this->assertTrue(TransferShipmentStatus::Draft->canChangeDestination());
        $this->assertFalse(TransferShipmentStatus::Completed->canChangeDestination());
    }
}
