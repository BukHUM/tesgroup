<?php

namespace Tests\Unit;

use App\Support\TransactionBulkStatus;
use App\Support\TransactionListStatus;
use PHPUnit\Framework\TestCase;

class TransactionBulkStatusTest extends TestCase
{
    public function test_can_select_open_overdue_row(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->subDays(3)->format('Y-m-d'),
            'completed_at' => null,
        ];

        $this->assertTrue(TransactionBulkStatus::canSelectForBulk($row));
    }

    public function test_cannot_select_completed_row(): void
    {
        $row = (object) [
            'inactive' => 0,
            'completed_at' => now()->format('Y-m-d H:i:s'),
        ];

        $this->assertFalse(TransactionBulkStatus::canSelectForBulk($row));
        $this->assertSame('รายการเสร็จสิ้นแล้ว', TransactionBulkStatus::skipReason($row));
    }

    public function test_cannot_select_cancelled_row(): void
    {
        $row = (object) [
            'inactive' => 1,
            'completed_at' => null,
        ];

        $this->assertFalse(TransactionBulkStatus::canSelectForBulk($row));
        $this->assertSame('รายการถูกยกเลิกแล้ว', TransactionBulkStatus::skipReason($row));
    }

    public function test_options_include_clear_backlog_targets(): void
    {
        $keys = array_keys(TransactionBulkStatus::options());

        $this->assertContains('in_progress', $keys);
        $this->assertContains('en_route_factory', $keys);
        $this->assertContains('completed', $keys);
        $this->assertContains('cancelled', $keys);
    }

    public function test_completed_label_matches_list_status(): void
    {
        $this->assertSame(
            'เสร็จสิ้น',
            TransactionListStatus::resolve((object) [
                'inactive' => 0,
                'doc_date' => now()->format('Y-m-d'),
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ])['label']
        );
    }
}
