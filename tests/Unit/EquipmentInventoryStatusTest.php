<?php

namespace Tests\Unit;

use App\Support\EquipmentInventoryStatus;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EquipmentInventoryStatusTest extends TestCase
{
    #[Test]
    public function labels_include_spare(): void
    {
        $labels = EquipmentInventoryStatus::labels();

        $this->assertSame('ใช้งาน', $labels['active']);
        $this->assertSame('ซ่อมบำรุง', $labels['maintenance']);
        $this->assertSame('เครื่องสำรอง', $labels['spare']);
        $this->assertSame('หยุดใช้งาน', $labels['inactive']);
    }

    #[Test]
    public function validation_rule_accepts_spare(): void
    {
        $this->assertSame(
            'required|in:active,maintenance,spare,inactive',
            EquipmentInventoryStatus::validationRule(),
        );
    }

    #[Test]
    public function paginator_total_uses_spare_count(): void
    {
        $stats = [
            'total' => 10,
            'active' => 6,
            'maintenance' => 1,
            'spare' => 2,
            'inactive' => 1,
        ];

        $this->assertSame(2, EquipmentInventoryStatus::paginatorTotal('spare', $stats));
        $this->assertSame(10, EquipmentInventoryStatus::paginatorTotal(null, $stats));
    }
}
