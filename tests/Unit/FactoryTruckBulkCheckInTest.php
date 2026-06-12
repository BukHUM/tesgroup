<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Services\Factory\FactoryTruckOperationsService;
use Carbon\Carbon;
use Tests\TestCase;

class FactoryTruckBulkCheckInTest extends TestCase
{
    private FactoryTruckOperationsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FactoryTruckOperationsService::class);
    }

    public function test_eligible_when_checked_in_and_not_checked_out(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'checked_in_at' => Carbon::now(),
            'hospital_checked_out_at' => null,
            'factory_checked_in_at' => null,
            'completed_at' => null,
        ]);

        $this->assertTrue($this->service->eligibleForFactoryBulkCheckout($tx));
    }

    public function test_eligible_when_has_waste_weight_even_without_checkin(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'checked_in_at' => null,
            'hospital_checked_out_at' => null,
            'factory_checked_in_at' => null,
            'completed_at' => null,
        ]);
        $tx->setRelation('details', collect([
            new TransactionDtl(['inactive' => 0, 'waste_weight' => 120.5]),
        ]));

        $this->assertTrue($this->service->eligibleForFactoryBulkCheckout($tx));
    }

    public function test_not_eligible_when_no_collection_evidence(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'checked_in_at' => null,
            'hospital_checked_out_at' => null,
            'factory_checked_in_at' => null,
            'completed_at' => null,
        ]);
        $tx->setRelation('details', collect([
            new TransactionDtl(['inactive' => 0, 'waste_weight' => 0]),
        ]));

        $this->assertFalse($this->service->eligibleForFactoryBulkCheckout($tx));
    }

    public function test_eligible_when_checked_out_but_not_factory_checked_in(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'checked_in_at' => Carbon::now(),
            'hospital_checked_out_at' => Carbon::now(),
            'factory_checked_in_at' => null,
            'completed_at' => null,
        ]);

        $this->assertTrue($this->service->eligibleForFactoryBulkCheckout($tx));
    }

    public function test_not_eligible_when_factory_checked_in(): void
    {
        $tx = new Transaction([
            'inactive' => 0,
            'checked_in_at' => Carbon::now(),
            'hospital_checked_out_at' => Carbon::now(),
            'factory_checked_in_at' => Carbon::now(),
            'completed_at' => null,
        ]);

        $this->assertFalse($this->service->eligibleForFactoryBulkCheckout($tx));
    }
}
