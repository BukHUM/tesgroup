<?php

namespace Tests\Unit;

use App\Support\FactoryVisitStatus;
use PHPUnit\Framework\TestCase;

class FactoryVisitStatusTest extends TestCase
{
    public function test_compute_weights_net_and_delta(): void
    {
        $result = FactoryVisitStatus::computeWeights(1240.0, 180.0, 1218.0);

        $this->assertSame(1060.0, $result['net']);
        $this->assertSame(-158.0, $result['delta']);
    }

    public function test_compute_weights_without_gross_returns_nulls(): void
    {
        $result = FactoryVisitStatus::computeWeights(null, 180.0, 500.0);

        $this->assertNull($result['net']);
        $this->assertNull($result['delta']);
    }

    public function test_open_statuses_exclude_closed(): void
    {
        $open = FactoryVisitStatus::openStatuses();

        $this->assertContains(FactoryVisitStatus::PENDING_APPROVAL, $open);
        $this->assertNotContains(FactoryVisitStatus::CLOSED, $open);
    }

    public function test_label_returns_thai_text(): void
    {
        $this->assertSame('รออนุมัติ', FactoryVisitStatus::label(FactoryVisitStatus::PENDING_APPROVAL));
    }
}
