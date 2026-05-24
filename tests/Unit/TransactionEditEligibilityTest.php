<?php

namespace Tests\Unit;

use App\Support\TransactionEditEligibility;
use App\Support\TransactionListStatus;
use PHPUnit\Framework\TestCase;

class TransactionEditEligibilityTest extends TestCase
{
    public function test_completed_transaction_is_locked(): void
    {
        $row = (object) [
            'inactive' => 0,
            'completed_at' => '2026-05-24 12:00:00',
            'checked_in_at' => null,
            'departure_started_at' => null,
        ];

        $this->assertTrue(TransactionEditEligibility::isLocked($row));
        $this->assertFalse(TransactionEditEligibility::canEdit($row));
        $this->assertSame('รายการเสร็จสิ้นแล้ว ไม่สามารถแก้ไขได้', TransactionEditEligibility::lockReason($row));
    }

    public function test_pending_transaction_can_edit(): void
    {
        $row = (object) [
            'inactive' => 0,
            'completed_at' => null,
            'checked_in_at' => null,
            'departure_started_at' => null,
        ];

        $this->assertFalse(TransactionEditEligibility::isLocked($row));
        $this->assertTrue(TransactionEditEligibility::canEdit($row));
        $this->assertTrue(TransactionEditEligibility::canDelete($row));
    }

    public function test_in_progress_requires_approval_before_edit(): void
    {
        $row = (object) [
            'inactive' => 0,
            'completed_at' => null,
            'departure_started_at' => '2026-05-24 08:00:00',
            'checked_in_at' => null,
            'approve_edit_by' => null,
            'edit_by' => null,
            'request_edit_by' => null,
        ];

        $this->assertFalse(TransactionEditEligibility::canEdit($row));
        $this->assertFalse(TransactionEditEligibility::canDelete($row));
        $this->assertTrue(TransactionEditEligibility::canRequestEditApproval($row));
    }

    public function test_approved_in_progress_can_edit(): void
    {
        $row = (object) [
            'inactive' => 0,
            'completed_at' => null,
            'departure_started_at' => '2026-05-24 08:00:00',
            'checked_in_at' => null,
            'approve_edit_by' => 99,
            'edit_by' => null,
            'request_edit_by' => 1,
        ];

        $this->assertTrue(TransactionEditEligibility::canEdit($row));
        $this->assertTrue(TransactionEditEligibility::awaitingEditApproval((object) [
            'request_edit_by' => 1,
            'approve_edit_by' => null,
        ]));
    }

    public function test_operational_activity_matches_list_status_helper(): void
    {
        $row = (object) [
            'departure_started_at' => '2026-05-24 08:00:00',
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
    }
}
