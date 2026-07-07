<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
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

        return new FactoryWeighingService($aggregator);
    }

    public function test_record_tare_rejects_when_tare_not_less_than_gross(): void
    {
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::GROSS_WEIGHED,
            'gross_weight_kg' => 5200.0,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('น้ำหนักรถเปล่า (5200.00 กก.) ต้องน้อยกว่าน้ำหนักรถมีของ (5200.00 กก.)');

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
}
