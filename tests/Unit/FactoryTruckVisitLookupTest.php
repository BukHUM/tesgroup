<?php

namespace Tests\Unit;

use App\Models\FactoryVisit;
use App\Models\FactoryVisitTransaction;
use App\Models\Transaction;
use App\Services\Factory\FactoryTruckOperationsService;
use App\Support\FactoryVisitStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class FactoryTruckVisitLookupTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as protected runRefreshDatabase;
    }

    private FactoryTruckOperationsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FactoryTruckOperationsService::class);
    }

    protected function refreshDatabase(): void
    {
        if (! in_array((string) config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Factory truck visit lookup tests require MySQL.');
        }

        $this->runRefreshDatabase();
    }

    public function test_find_visit_for_truck_matches_backlog_doc_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 16:30:00'));

        $transaction = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-07-04',
            'ref_no' => 'TN-2607040011',
            'hospital_id' => 1,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'hospital_checked_out_at' => Carbon::parse('2026-07-04 18:00:00'),
        ]);

        $visit = FactoryVisit::create([
            'inactive' => 0,
            'visit_date' => '2026-07-05',
            'factory_id' => 1,
            'car_id' => 1,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::PENDING_APPROVAL,
            'gross_weight_kg' => 1400,
            'tare_weight_kg' => 1200,
            'arrived_at' => Carbon::parse('2026-07-05 11:50:00'),
            'created_by' => 1,
        ]);

        FactoryVisitTransaction::create([
            'factory_visit_id' => $visit->id,
            'transaction_id' => $transaction->id,
            'approval_status' => FactoryVisitStatus::APPROVAL_PENDING,
        ]);

        $found = $this->invokeFindVisitForTruck(1, 1, '2026-07-04');

        $this->assertNotNull($found);
        $this->assertSame((int) $visit->id, (int) $found->id);
    }

    public function test_truck_detail_shows_pending_approval_for_backlog_visit(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-05 16:30:00'));

        $transaction = Transaction::create([
            'inactive' => 0,
            'doc_date' => '2026-07-04',
            'ref_no' => 'TN-2607040011',
            'hospital_id' => 1,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'car_id' => 1,
            'waste_type_id' => 1,
            'created_by' => 1,
            'tankcar' => 'N',
            'qty' => 0,
            'time_in' => '080000',
            'hospital_checked_out_at' => Carbon::parse('2026-07-04 18:00:00'),
        ]);

        $visit = FactoryVisit::create([
            'inactive' => 0,
            'visit_date' => '2026-07-05',
            'factory_id' => 1,
            'car_id' => 1,
            'route_parent_zone_id' => 1,
            'status' => FactoryVisitStatus::PENDING_APPROVAL,
            'gross_weight_kg' => 1400,
            'tare_weight_kg' => 1200,
            'arrived_at' => Carbon::parse('2026-07-05 11:50:00'),
            'created_by' => 1,
        ]);

        FactoryVisitTransaction::create([
            'factory_visit_id' => $visit->id,
            'transaction_id' => $transaction->id,
            'approval_status' => FactoryVisitStatus::APPROVAL_PENDING,
        ]);

        $detail = $this->service->truckDetail(1, 1, '2026-07-04');
        $stop = $detail['stops'][0] ?? null;

        $this->assertNotNull($stop);
        $this->assertSame('pending_approval', $stop['phase_key']);
        $this->assertSame('รออนุมัติ', $stop['phase_label']);
        $this->assertNotNull($transaction->fresh()->factory_checked_in_at);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function invokeFindVisitForTruck(int $carId, int $factoryId, string $date): ?FactoryVisit
    {
        $method = new ReflectionMethod(FactoryTruckOperationsService::class, 'findVisitForTruck');
        $method->setAccessible(true);

        return $method->invoke($this->service, $carId, $factoryId, $date);
    }
}
