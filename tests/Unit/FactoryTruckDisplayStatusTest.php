<?php

namespace Tests\Unit;

use App\Services\Factory\FactoryTruckOperationsService;
use Tests\TestCase;

class FactoryTruckDisplayStatusTest extends TestCase
{
    private FactoryTruckOperationsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FactoryTruckOperationsService::class);
    }

    public function test_display_status_shows_approved_when_all_transactions_approved(): void
    {
        $status = $this->service->resolveTruckDisplayStatus(
            ['key' => 'pending_approval', 'label' => 'รออนุมัติ'],
            true,
            1,
            1,
            0,
        );

        $this->assertSame('approved', $status['key']);
        $this->assertSame('อนุมัติแล้ว', $status['label']);
    }

    public function test_display_status_shows_pending_when_weighed_with_pending_items(): void
    {
        $status = $this->service->resolveTruckDisplayStatus(
            ['key' => 'at_factory', 'label' => 'ถึงโรงกำจัด'],
            true,
            2,
            1,
            1,
        );

        $this->assertSame('pending_approval', $status['key']);
        $this->assertSame('รออนุมัติ', $status['label']);
    }

    public function test_display_status_shows_weighed_done_after_full_weigh_without_approval_queue(): void
    {
        $status = $this->service->resolveTruckDisplayStatus(
            ['key' => 'at_factory', 'label' => 'ถึงโรงกำจัด'],
            true,
            0,
            0,
            0,
        );

        $this->assertSame('weighed_done', $status['key']);
        $this->assertSame('ชั่งน้ำหนักแล้ว', $status['label']);
    }
}
