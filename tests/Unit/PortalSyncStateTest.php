<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Support\OfflineTransactionSyncStatus;
use App\Support\PortalSyncState;
use Tests\TestCase;

class PortalSyncStateTest extends TestCase
{
    public function test_resolve_ready_to_confirm_when_evidence_complete(): void
    {
        $transaction = new Transaction([
            'sync_status' => OfflineTransactionSyncStatus::SYNCED,
            'customer_confirmed_at' => null,
        ]);

        $state = PortalSyncState::resolve($transaction, [
            'confirmed' => false,
            'photos_complete' => true,
            'pin_active' => true,
        ], 12.5);

        $this->assertSame(PortalSyncState::READY_TO_CONFIRM, $state);
        $this->assertSame('กรุณายืนยันการเก็บขน', PortalSyncState::customerLabel($state));
    }

    public function test_resolve_syncing_when_sync_status_pending(): void
    {
        $transaction = new Transaction([
            'sync_status' => OfflineTransactionSyncStatus::PENDING,
        ]);

        $state = PortalSyncState::resolve($transaction, [
            'confirmed' => false,
            'photos_complete' => false,
            'pin_active' => true,
        ], 0);

        $this->assertSame(PortalSyncState::SYNCING, $state);
    }

    public function test_resolve_sync_failed_is_not_customer_visible(): void
    {
        $transaction = new Transaction([
            'sync_status' => OfflineTransactionSyncStatus::FAILED,
        ]);

        $state = PortalSyncState::resolve($transaction, [], 0);

        $this->assertSame(PortalSyncState::SYNC_FAILED, $state);
        $this->assertFalse(PortalSyncState::isCustomerVisible($state));
    }

    public function test_list_badge_not_applied_before_collection_starts(): void
    {
        $transaction = (object) [
            'inactive' => 0,
            'doc_date' => now()->addDay()->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'hospital_checked_out_at' => null,
            'completed_at' => null,
        ];

        $this->assertNull(
            PortalSyncState::listBadgeForTransaction($transaction, PortalSyncState::AWAITING_EVIDENCE),
        );
    }

    public function test_list_badge_applied_after_collection_starts(): void
    {
        $transaction = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => now()->toDateTimeString(),
            'hospital_checked_out_at' => null,
            'completed_at' => null,
        ];

        $badge = PortalSyncState::listBadgeForTransaction($transaction, PortalSyncState::AWAITING_EVIDENCE);

        $this->assertNotNull($badge);
        $this->assertSame('กำลังเก็บขน', $badge['label']);
    }

    public function test_customer_label_before_collection_uses_schedule_label(): void
    {
        $transaction = (object) [
            'inactive' => 0,
            'doc_date' => now()->addDays(2)->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $this->assertSame(
            'นัดเก็บขน',
            PortalSyncState::customerLabelForTransaction($transaction, PortalSyncState::AWAITING_EVIDENCE),
        );
    }

    public function test_evidence_checklist_pin_ready_requires_weights_and_photos(): void
    {
        $checklist = PortalSyncState::evidenceChecklist([
            'photos_complete' => false,
            'pin_active' => true,
        ], 0);

        $this->assertFalse($checklist['pin_ready']);
        $this->assertTrue($checklist['pin_configured']);
    }

    public function test_evidence_workflow_steps_marks_pin_ready_only_when_prerequisites_met(): void
    {
        $steps = PortalSyncState::evidenceWorkflowSteps([
            'photos_complete' => false,
            'pin_active' => true,
            'confirmed' => false,
        ], 0);

        $pinStep = collect($steps)->firstWhere('key', 'pin_ready');
        $this->assertNotNull($pinStep);
        $this->assertSame('pending', $pinStep['state']);
        $this->assertNull($pinStep['completed_at']);
    }

    public function test_evidence_workflow_hidden_before_collection_starts(): void
    {
        $transaction = (object) [
            'inactive' => 0,
            'doc_date' => now()->addDays(2)->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $this->assertFalse(
            PortalSyncState::shouldShowEvidenceWorkflow($transaction, PortalSyncState::AWAITING_EVIDENCE),
        );
    }

    public function test_detail_banner_for_scheduled_item(): void
    {
        $transaction = (object) [
            'inactive' => 0,
            'doc_date' => now()->addDays(2)->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $banner = PortalSyncState::detailBannerForTransaction($transaction, PortalSyncState::AWAITING_EVIDENCE);

        $this->assertSame('นัดเก็บขน', $banner['label']);
        $this->assertSame('รอทีมเข้าเก็บตามวันและเวลาที่กำหนด', $banner['hint']);
        $this->assertSame('scheduled', $banner['modifier']);
    }
}
