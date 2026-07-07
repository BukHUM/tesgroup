<?php

namespace Tests\Unit;

use App\Support\PortalCustomerCompletion;
use App\Support\PortalTransactionTab;
use App\Support\TransactionListStatus;
use Tests\TestCase;

class PortalTransactionTabTest extends TestCase
{
    public function test_upcoming_row_has_future_doc_date(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->addDay()->toDateString(),
            'completed_at' => null,
            'departure_started_at' => null,
            'checked_in_at' => null,
            'hospital_checked_out_at' => null,
        ];

        $this->assertSame(PortalTransactionTab::UPCOMING, PortalTransactionTab::categoryForRow($row));
    }

    public function test_completed_row_goes_to_completed_tab(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->toDateString(),
            'completed_at' => now()->toDateTimeString(),
            'customer_confirmed_at' => now()->toDateTimeString(),
            'hospital_checked_out_at' => now()->toDateTimeString(),
            'departure_started_at' => null,
            'checked_in_at' => null,
        ];

        $this->assertSame(PortalTransactionTab::COMPLETED, PortalTransactionTab::categoryForRow($row));
        $this->assertTrue(PortalCustomerCompletion::isCompleted($row));
        $this->assertTrue(TransactionListStatus::hasCompleted($row));
    }

    public function test_factory_completed_without_customer_confirm_stays_open(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->subDay()->toDateString(),
            'completed_at' => now()->toDateTimeString(),
            'customer_confirmed_at' => null,
            'hospital_checked_out_at' => now()->toDateTimeString(),
            'departure_started_at' => null,
            'checked_in_at' => null,
        ];

        $this->assertFalse(PortalCustomerCompletion::isCompleted($row));
        $this->assertSame(PortalTransactionTab::OVERDUE, PortalTransactionTab::categoryForRow($row));
    }

    public function test_overdue_pending_not_completed(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->subDay()->toDateString(),
            'completed_at' => null,
            'departure_started_at' => null,
            'checked_in_at' => null,
            'hospital_checked_out_at' => null,
        ];

        $this->assertSame(PortalTransactionTab::OVERDUE, PortalTransactionTab::categoryForRow($row));
    }
}
