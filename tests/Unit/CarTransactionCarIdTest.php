<?php

namespace Tests\Unit;

use App\Models\Car;
use Tests\TestCase;

class CarTransactionCarIdTest extends TestCase
{
    public function test_resolve_transaction_car_id_returns_positive_when_provided(): void
    {
        $this->assertSame(42, Car::resolveTransactionCarId(42));
        $this->assertSame(42, Car::resolveTransactionCarId('42'));
    }

}
