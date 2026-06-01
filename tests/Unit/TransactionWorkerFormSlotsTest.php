<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionWorkerFormSlotsTest extends TestCase
{
    #[Test]
    public function worker_form_slots_defaults_to_three(): void
    {
        $this->assertSame(3, (int) config('transaction.worker_form_slots'));
    }
}
