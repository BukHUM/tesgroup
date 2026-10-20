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
        $this->assertSame('หัว 10 ล้อ', VehicleKind::Head10w->label());
    }

    public function test_shipment_status_destination_rules(): void
    {
        $this->assertTrue(TransferShipmentStatus::Draft->canChangeDestination());
        $this->assertFalse(TransferShipmentStatus::Completed->canChangeDestination());
    }
}
