<?php

namespace Tests\Unit;

use App\Support\TransactionListStatus;
use PHPUnit\Framework\TestCase;

class TransactionListStatusTest extends TestCase
{
    public function test_has_operational_activity_when_departing(): void
    {
        $row = (object) [
            'departure_started_at' => '2026-05-23 08:00:00',
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
    }

    public function test_has_operational_activity_when_checked_in(): void
    {
        $row = (object) [
            'departure_started_at' => null,
            'checked_in_at' => '2026-05-23 09:00:00',
            'completed_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
    }

    public function test_has_no_operational_activity_when_pending(): void
    {
        $row = (object) [
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $this->assertFalse(TransactionListStatus::hasOperationalActivity($row));
    }

    public function test_pending_status_label_for_today_without_activity(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $status = TransactionListStatus::resolve($row);

        $this->assertSame('pending', $status['key']);
    }

    public function test_departing_status_not_pending(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => now()->subHour()->toDateTimeString(),
            'checked_in_at' => null,
            'completed_at' => null,
            'line_near_arrival_sent_at' => null,
        ];

        $status = TransactionListStatus::resolve($row);

        $this->assertSame('departing', $status['key']);
        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
    }
}
