<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Models\Transaction;
use App\Services\Factory\FactoryTruckOperationsService;
use App\Support\FactoryVisitStatus;
use Tests\TestCase;

class FactoryTruckStopPhaseTest extends TestCase
{
    private FactoryTruckOperationsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FactoryTruckOperationsService::class);
    }

    public function test_stop_still_collecting_before_factory_check_in(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'checked_in_at' => now(),
            'hospital_checked_out_at' => null,
            'factory_checked_in_at' => null,
            'completed_at' => null,
        ]);

        $phase = $this->service->resolveStopPhaseForTruckPage($tx, null, null);

        $this->assertSame('arrived', $phase['key']);
        $this->assertSame('ถึงแล้ว (กำลังทำงาน)', $phase['label']);
    }

    public function test_stop_shows_factory_checked_in_at_disposal_site(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'factory_checked_in_at' => now(),
            'completed_at' => null,
        ]);

        $phase = $this->service->resolveStopPhaseForTruckPage($tx, null, null);

        $this->assertSame('factory_checked_in', $phase['key']);
        $this->assertSame('เช็คอินที่โรงกำจัด', $phase['label']);
    }

    public function test_stop_shows_weighing_when_visit_has_gross_only(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'factory_checked_in_at' => now(),
            'completed_at' => null,
        ]);
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::GROSS_WEIGHED,
            'gross_weight_kg' => 2500,
            'tare_weight_kg' => null,
        ]);

        $phase = $this->service->resolveStopPhaseForTruckPage($tx, $visit, FactoryVisitStatus::APPROVAL_PENDING);

        $this->assertSame('weighing', $phase['key']);
        $this->assertSame('กำลังชั่งน้ำหนัก', $phase['label']);
    }

    public function test_stop_shows_pending_approval_after_full_weigh(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'factory_checked_in_at' => now(),
            'completed_at' => null,
        ]);
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::PENDING_APPROVAL,
            'gross_weight_kg' => 2500,
            'tare_weight_kg' => 2000,
        ]);

        $phase = $this->service->resolveStopPhaseForTruckPage($tx, $visit, FactoryVisitStatus::APPROVAL_PENDING);

        $this->assertSame('pending_approval', $phase['key']);
        $this->assertSame('รออนุมัติ', $phase['label']);
    }

    public function test_stop_shows_approved_when_pivot_approved(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'factory_checked_in_at' => now(),
            'completed_at' => null,
        ]);
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::APPROVED,
            'gross_weight_kg' => 2500,
            'tare_weight_kg' => 2000,
        ]);

        $phase = $this->service->resolveStopPhaseForTruckPage($tx, $visit, FactoryVisitStatus::APPROVAL_APPROVED);

        $this->assertSame('factory_approved', $phase['key']);
        $this->assertSame('อนุมัติแล้ว', $phase['label']);
    }

    public function test_stop_shows_pending_approval_after_reopen(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'factory_checked_in_at' => now(),
            'completed_at' => null,
        ]);
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::APPROVED,
            'gross_weight_kg' => 2500,
            'tare_weight_kg' => 2000,
        ]);

        $phase = $this->service->resolveStopPhaseForTruckPage($tx, $visit, FactoryVisitStatus::APPROVAL_PENDING);

        $this->assertSame('pending_approval', $phase['key']);
        $this->assertSame('รออนุมัติ', $phase['label']);
    }

    public function test_can_edit_cargo_weights_after_factory_complete_and_approval(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'factory_checked_in_at' => now(),
            'completed_at' => now(),
        ]);
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::CLOSED,
            'gross_weight_kg' => 2000,
            'tare_weight_kg' => 1500,
        ]);

        $this->assertTrue($this->service->canEditCargoWeightsOnTruckPage(
            $tx,
            $visit,
            FactoryVisitStatus::APPROVAL_APPROVED,
        ));
    }

    public function test_stop_shows_pending_approval_when_in_visit_without_factory_check_in(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'hospital_checked_out_at' => now(),
            'factory_checked_in_at' => null,
            'completed_at' => null,
        ]);
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::PENDING_APPROVAL,
            'gross_weight_kg' => 1400,
            'tare_weight_kg' => 1200,
        ]);

        $phase = $this->service->resolveStopPhaseForTruckPage(
            $tx,
            $visit,
            FactoryVisitStatus::APPROVAL_PENDING,
        );

        $this->assertSame('pending_approval', $phase['key']);
        $this->assertSame('รออนุมัติ', $phase['label']);
    }

    public function test_stop_shows_bins_unloaded_when_visit_unloaded(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'hospital_checked_out_at' => now(),
            'factory_checked_in_at' => null,
            'completed_at' => null,
        ]);
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::UNLOADED,
            'gross_weight_kg' => 1400,
            'tare_weight_kg' => null,
        ]);

        $phase = $this->service->resolveStopPhaseForTruckPage(
            $tx,
            $visit,
            FactoryVisitStatus::APPROVAL_PENDING,
        );

        $this->assertSame('bins_unloaded', $phase['key']);
        $this->assertSame('ลงถังที่โรงกำจัดแล้ว', $phase['label']);
    }

    public function test_cannot_edit_cargo_weights_before_truck_weigh(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'factory_checked_in_at' => now(),
            'completed_at' => null,
        ]);
        $visit = new FactoryVisit([
            'status' => FactoryVisitStatus::GROSS_WEIGHED,
            'gross_weight_kg' => 2000,
            'tare_weight_kg' => null,
        ]);

        $this->assertFalse($this->service->canEditCargoWeightsOnTruckPage(
            $tx,
            $visit,
            FactoryVisitStatus::APPROVAL_APPROVED,
        ));
    }
}
