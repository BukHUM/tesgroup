<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Services\Factory\FactoryVisitService;
use App\Support\FactoryVisitStatus;
use Tests\TestCase;

class FactoryVisitMarkUnloadedValidationTest extends TestCase
{
    public function test_mark_unloaded_requires_gross_weight(): void
    {
        $visit = new FactoryVisit([
            'inactive' => 0,
            'status' => FactoryVisitStatus::ARRIVED,
            'gross_weight_kg' => null,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ต้องชั่งรถมีของก่อนลงถัง');

        app(FactoryVisitService::class)->markUnloaded($visit, 99);
    }
}
