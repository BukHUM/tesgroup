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
}
