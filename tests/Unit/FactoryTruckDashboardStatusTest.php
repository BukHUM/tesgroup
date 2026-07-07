<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Services\Factory\FactoryTruckOperationsService;
use App\Support\FactoryVisitStatus;
use ReflectionMethod;
use Tests\TestCase;

class FactoryTruckDashboardStatusTest extends TestCase
{
    private FactoryTruckOperationsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FactoryTruckOperationsService::class);
    }

    public function test_dashboard_status_en_route_when_hospital_done_but_not_factory_check_in(): void
    {
        $stats = [
            'stops_total' => 3,
            'stops_done_factory' => 0,
            'stops_collected' => 3,
            'stops_en_route' => 3,
            'stops_factory_checked_in' => 0,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];

        $status = $this->invokeDashboardStatus($stats, null, null);

        $this->assertSame('en_route_factory', $status['key']);
        $this->assertSame('กำลังส่งไปยังศูนย์กำจัด', $status['label']);
    }

    public function test_dashboard_status_at_factory_after_factory_check_in(): void
    {
        $stats = [
            'stops_total' => 3,
            'stops_done_factory' => 0,
            'stops_collected' => 3,
            'stops_en_route' => 0,
            'stops_factory_checked_in' => 3,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];

        $status = $this->invokeDashboardStatus($stats, null, null);

        $this->assertSame('at_factory', $status['key']);
        $this->assertSame('ถึงโรงกำจัด', $status['label']);
    }

    public function test_truck_phase_en_route_before_factory_check_in(): void
    {
        $stats = [
            'stops_total' => 3,
            'stops_done_factory' => 0,
            'stops_collected' => 3,
            'stops_en_route' => 3,
            'stops_factory_checked_in' => 0,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];

        $phase = $this->invokeTruckPhase($stats, null, null);

        $this->assertSame('en_route_factory', $phase['key']);
    }

    public function test_can_weigh_false_before_factory_check_in(): void
    {
        $stats = [
            'stops_total' => 3,
            'stops_done_factory' => 0,
            'stops_collected' => 3,
            'stops_en_route' => 3,
            'stops_factory_checked_in' => 0,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];

        $this->assertFalse($this->invokeCanStartTruckWeighing($stats, null, null));
    }

    public function test_can_weigh_true_after_factory_check_in(): void
    {
        $stats = [
            'stops_total' => 3,
            'stops_done_factory' => 0,
            'stops_collected' => 3,
            'stops_en_route' => 0,
            'stops_factory_checked_in' => 3,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];

        $this->assertTrue($this->invokeCanStartTruckWeighing($stats, null, null));
    }

    public function test_open_visit_counts_as_at_factory(): void
    {
        $stats = [
            'stops_total' => 3,
            'stops_done_factory' => 0,
            'stops_collected' => 3,
            'stops_en_route' => 3,
            'stops_factory_checked_in' => 0,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];
        $visit = new FactoryVisit(['status' => FactoryVisitStatus::ARRIVED]);

        $status = $this->invokeDashboardStatus($stats, $visit, null);

        $this->assertSame('at_factory', $status['key']);
    }

    public function test_active_truck_stays_visible_while_visit_pending_approval(): void
    {
        $stats = [
            'stops_total' => 1,
            'stops_done_factory' => 1,
            'stops_collected' => 0,
            'stops_en_route' => 0,
            'stops_factory_checked_in' => 0,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];
        $visit = new FactoryVisit(['status' => FactoryVisitStatus::PENDING_APPROVAL]);

        $this->assertTrue($this->invokeIsActiveTruck($stats, $visit));
    }

    public function test_active_truck_hidden_when_all_stops_done_and_no_open_visit(): void
    {
        $stats = [
            'stops_total' => 1,
            'stops_done_factory' => 1,
            'stops_collected' => 0,
            'stops_en_route' => 0,
            'stops_factory_checked_in' => 0,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];

        $this->assertFalse($this->invokeIsActiveTruck($stats, null));
    }

    public function test_dashboard_status_pending_approval_when_visit_weighed(): void
    {
        $stats = [
            'stops_total' => 1,
            'stops_done_factory' => 0,
            'stops_collected' => 1,
            'stops_en_route' => 0,
            'stops_factory_checked_in' => 1,
            'stops_in_progress' => 0,
            'stops_pending' => 0,
        ];
        $visit = new FactoryVisit(['status' => FactoryVisitStatus::PENDING_APPROVAL]);

        $status = $this->invokeDashboardStatus($stats, $visit, null);

        $this->assertSame('pending_approval', $status['key']);
        $this->assertSame('รออนุมัติ', $status['label']);
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    private function invokeIsActiveTruck(array $stats, ?FactoryVisit $visit): bool
    {
        $method = new ReflectionMethod(FactoryTruckOperationsService::class, 'isActiveTruck');
        $method->setAccessible(true);

        return $method->invoke($this->service, $stats, $visit);
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return array{key: string, label: string}
     */
    private function invokeDashboardStatus(array $stats, ?FactoryVisit $visit, ?array $checkin): array
    {
        $method = new ReflectionMethod(FactoryTruckOperationsService::class, 'resolveDashboardStatus');
        $method->setAccessible(true);

        return $method->invoke($this->service, $stats, $visit, $checkin);
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return array{key: string, label: string}
     */
    private function invokeTruckPhase(array $stats, ?FactoryVisit $visit, ?array $checkin): array
    {
        $method = new ReflectionMethod(FactoryTruckOperationsService::class, 'resolveTruckPhase');
        $method->setAccessible(true);

        return $method->invoke($this->service, $stats, $visit, $checkin);
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    private function invokeCanStartTruckWeighing(array $stats, ?FactoryVisit $visit, ?array $checkin): bool
    {
        $method = new ReflectionMethod(FactoryTruckOperationsService::class, 'canStartTruckWeighing');
        $method->setAccessible(true);

        return $method->invoke($this->service, $stats, $visit, $checkin);
    }
}
