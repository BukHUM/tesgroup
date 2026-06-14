<?php

namespace Tests\Unit;

use App\Services\Transaction\TransactionPersonnelAvailabilityService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionPersonnelAvailabilityServiceTest extends TestCase
{
    private TransactionPersonnelAvailabilityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(TransactionPersonnelAvailabilityService::class);
    }

    #[Test]
    public function trip_key_includes_date_car_factory_route(): void
    {
        $this->assertSame(
            '2026-06-14|5|10|132',
            $this->service->tripKey('2026-06-14', 5, 10, 132),
        );
    }

    #[Test]
    public function trip_context_requires_factory_and_route(): void
    {
        $this->assertTrue($this->service->isTripContextComplete(10, 132));
        $this->assertFalse($this->service->isTripContextComplete(0, 132));
        $this->assertFalse($this->service->isTripContextComplete(10, 0));
    }

    #[Test]
    public function same_trip_key_allows_zero_car(): void
    {
        $this->assertSame(
            '2026-06-14|0|10|132',
            $this->service->tripKey('2026-06-14', 0, 10, 132),
        );
    }
}
