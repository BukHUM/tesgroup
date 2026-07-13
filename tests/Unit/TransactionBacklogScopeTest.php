<?php

namespace Tests\Unit;

use App\Support\TransactionBacklogReason;
use App\Support\TransactionBacklogScope;
use App\Support\TransactionListStatus;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class TransactionBacklogScopeTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_past_backlog_row_before_today_and_open(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-14'));

        $row = (object) [
            'inactive' => 0,
            'doc_date' => '2026-06-12',
            'completed_at' => null,
            'backlog_resolved_at' => null,
        ];

        $this->assertTrue(TransactionBacklogScope::isPastBacklogRow($row));
        $this->assertTrue(TransactionBacklogScope::canResolve($row));
        $this->assertNull(TransactionBacklogScope::skipReason($row));
    }

    public function test_resolved_row_is_not_backlog(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-14'));

        $row = (object) [
            'inactive' => 0,
            'doc_date' => '2026-06-12',
            'completed_at' => null,
            'backlog_resolved_at' => '2026-06-13 10:00:00',
        ];

        $this->assertFalse(TransactionBacklogScope::isPastBacklogRow($row));
        $this->assertSame('จัดการงานค้างแล้ว', TransactionBacklogScope::skipReason($row));
    }

    public function test_operational_activity_blocks_resolve(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-14'));

        $row = (object) [
            'inactive' => 0,
            'doc_date' => '2026-06-12',
            'completed_at' => null,
            'backlog_resolved_at' => null,
            'departure_started_at' => '2026-06-12 08:00:00',
            'checked_in_at' => null,
            'hospital_checked_out_at' => null,
            'factory_checked_in_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
        $this->assertFalse(TransactionBacklogScope::canResolve($row));
        $this->assertNotNull(TransactionBacklogScope::skipReason($row));
    }

    public function test_admin_may_force_cancel_in_progress_backlog(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-14'));

        $row = (object) [
            'inactive' => 0,
            'doc_date' => '2026-06-12',
            'completed_at' => null,
            'backlog_resolved_at' => null,
            'checked_in_at' => '2026-06-12 09:00:00',
            'departure_started_at' => '2026-06-12 08:00:00',
            'hospital_checked_out_at' => null,
            'factory_checked_in_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
        $this->assertTrue(TransactionBacklogScope::canResolve($row, null, true));
        $this->assertNull(TransactionBacklogScope::skipReason($row, null, true));
    }

    public function test_reason_codes_include_other(): void
    {
        $this->assertTrue(TransactionBacklogReason::isValid('other'));
        $this->assertSame('ยกเลิกรายการ', TransactionBacklogReason::actionLabel('cancel'));
    }
}
