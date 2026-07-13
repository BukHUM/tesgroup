<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Services\Factory\FactoryVisitTankDropSyncService;
use App\Services\Factory\FactoryVisitWeightAggregator;
use App\Services\Factory\FactoryWeighingService;
use App\Support\FactoryVisitStatus;
use Tests\TestCase;

class FactoryWeighingTareTest extends TestCase
{
    private function service(): FactoryWeighingService
    {
        $aggregator = $this->createMock(FactoryVisitWeightAggregator::class);
        $aggregator->method('refreshVisitTotals')->willReturnCallback(
            static fn (FactoryVisit $visit) => $visit,
        );

        $tankDrop = $this->createMock(FactoryVisitTankDropSyncService::class);

        return new FactoryWeighingService($aggregator, $tankDrop);
    }

    public function test_record_tare_rejects_when_tare_not_less_than_gross(): void
    {
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::GROSS_WEIGHED,
            'gross_weight_kg' => 5200.0,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('น้ำหนักรถเปล่า (5200.00 กก.) ต้องน้อยกว่าน้ำหนักรถมีของ (5200.00 กก.) — ถ้าขั้นชั่งรวมใส่ผิด');

        $this->service()->recordTare($visit, 5200.0, 1);
    }

    public function test_record_tare_rejects_after_visit_approved(): void
    {
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::APPROVED,
            'gross_weight_kg' => 5200.0,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ไม่สามารถบันทึกชั่งรถเปล่าในสถานะ');

        $this->service()->recordTare($visit, 1800.0, 1);
    }

    public function test_record_tare_rejects_without_gross(): void
    {
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::GROSS_WEIGHED,
            'gross_weight_kg' => null,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ต้องชั่งรถมีของก่อน');

        $this->service()->recordTare($visit, 1800.0, 1);
    }

    public function test_record_gross_allows_unloaded_before_tare(): void
    {
        $visit = $this->createPartialMock(FactoryVisit::class, ['save', 'fresh']);
        $visit->fill([
            'status' => FactoryVisitStatus::UNLOADED,
            'gross_weight_kg' => 134.56,
            'tare_weight_kg' => null,
        ]);
        $visit->method('save')->willReturn(true);
        $visit->method('fresh')->willReturnSelf();

        $updated = $this->service()->recordGross($visit, 5200.0, 1);

        $this->assertSame(5200.0, (float) $updated->gross_weight_kg);
        $this->assertSame(FactoryVisitStatus::GROSS_WEIGHED, $updated->status);
    }

    public function test_record_gross_rejects_after_tare_saved(): void
    {
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::UNLOADED,
            'gross_weight_kg' => 5200.0,
            'tare_weight_kg' => 1800.0,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ชั่งรถเปล่าแล้ว');

        $this->service()->recordGross($visit, 5300.0, 1);
    }
}
