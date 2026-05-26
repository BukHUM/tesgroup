<?php

namespace Tests\Unit;

use App\Models\HospitalContract;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HospitalContractTest extends TestCase
{
    #[Test]
    public function hos_id_accessor_aliases_hospital_id(): void
    {
        $contract = new HospitalContract(['hospital_id' => 42]);

        $this->assertSame(42, $contract->hos_id);

        $contract->hos_id = 99;

        $this->assertSame(99, $contract->hospital_id);
    }
}
