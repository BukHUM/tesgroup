<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Services\Factory\FactoryVisitTankDropSyncService;
use App\Services\Factory\FactoryVisitWeightAggregator;
use App\Services\Factory\FactoryWeighingService;
use App\Support\FactoryVisitStatus;
use Tests\TestCase;

class FactoryWeighingCompleteTest extends TestCase
{
    public function test_complete_weighing_rejects_tare_not_less_than_gross(): void
    {
        $visit = new FactoryVisit(['status' => FactoryVisitStatus::ARRIVED]);
        $service = new FactoryWeighingService(
            $this->createMock(FactoryVisitWeightAggregator::class),
            $this->createMock(FactoryVisitTankDropSyncService::class),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('น้ำหนักรถเปล่าต้องน้อยกว่าน้ำหนักชั่งทั้งหมด');

        $service->completeWeighing($visit, 500.0, 500.0, 1);
    }
}
