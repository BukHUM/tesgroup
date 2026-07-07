<?php

namespace Tests\Unit;

use App\Support\PortalCustomerCompletion;
use Tests\TestCase;

class PortalCustomerCompletionTest extends TestCase
{
    public function test_completed_requires_customer_confirm_and_hospital_checkout(): void
    {
        $row = (object) [
            'customer_confirmed_at' => now()->toDateTimeString(),
            'hospital_checked_out_at' => now()->toDateTimeString(),
            'completed_at' => null,
        ];

        $this->assertTrue(PortalCustomerCompletion::isCompleted($row));
    }

    public function test_factory_completed_without_customer_confirm_is_not_portal_completed(): void
    {
        $row = (object) [
            'customer_confirmed_at' => null,
            'hospital_checked_out_at' => now()->toDateTimeString(),
            'completed_at' => now()->toDateTimeString(),
        ];

        $this->assertFalse(PortalCustomerCompletion::isCompleted($row));
    }

    public function test_customer_confirmed_without_checkout_is_not_portal_completed(): void
    {
        $row = (object) [
            'customer_confirmed_at' => now()->toDateTimeString(),
            'hospital_checked_out_at' => null,
            'completed_at' => null,
        ];

        $this->assertFalse(PortalCustomerCompletion::isCompleted($row));
    }
}
