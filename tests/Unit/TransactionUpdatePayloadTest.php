<?php

namespace Tests\Unit;

use App\Http\Controllers\TransactionController;
use App\Services\TransactionPerformanceService;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class TransactionUpdatePayloadTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_update_payload_does_not_clear_ref_no_or_created_by(): void
    {
        $performance = Mockery::mock(TransactionPerformanceService::class);
        $controller = new TransactionController($performance);
        $method = new \ReflectionMethod($controller, 'transactionUpdatePayloadFromRequest');
        $method->setAccessible(true);

        $request = Request::create('/transactions/1', 'PUT', [
            'doc_date' => '2026-06-15',
            'route_parent_zone_id' => 1,
            'hospital_id' => 2,
            'factory_id' => 3,
            'driver_id' => 4,
            'waste_type_id' => 5,
            'tankcar' => 'Y',
            'time_in' => '08:00',
            'car_id' => 12,
            'ref_no' => 'TN-26061500001',
        ]);

        /** @var array<string, mixed> $payload */
        $payload = $method->invoke($controller, $request);

        $this->assertArrayNotHasKey('ref_no', $payload);
        $this->assertArrayNotHasKey('created_by', $payload);
        $this->assertSame('2026-06-15', $payload['doc_date']);
    }
}
