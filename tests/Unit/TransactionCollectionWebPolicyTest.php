<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\TransactionCollectionWebPolicy;
use PHPUnit\Framework\TestCase;

class TransactionCollectionWebPolicyTest extends TestCase
{
    public function test_admin_can_override_collection_status(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(true);
        $user->method('hasWebPermission')->willReturn(true);
        $user->method('workRouteIds')->willReturn([]);

        $this->assertTrue(TransactionCollectionWebPolicy::canOverrideCollectionStatus($user));
        $this->assertTrue(TransactionCollectionWebPolicy::canBulkCheckInAtFactory($user));
        $this->assertTrue(TransactionCollectionWebPolicy::canPerformFactoryActions($user));
    }

    public function test_factory_staff_with_transactions_permission_can_perform_factory_actions(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturnCallback(
            fn (string $key) => $key === 'transactions'
        );
        $user->method('workRouteIds')->willReturn([10]);

        $this->assertFalse(TransactionCollectionWebPolicy::canOverrideCollectionStatus($user));
        $this->assertFalse(TransactionCollectionWebPolicy::canBulkCheckInAtFactory($user));
        $this->assertTrue(TransactionCollectionWebPolicy::canPerformFactoryActions($user));
        $this->assertTrue(TransactionCollectionWebPolicy::userCanAccessTransactionRoute($user, 10));
        $this->assertFalse(TransactionCollectionWebPolicy::userCanAccessTransactionRoute($user, 99));
    }

    public function test_user_without_transactions_permission_cannot_perform_factory_actions(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturn(false);

        $this->assertFalse(TransactionCollectionWebPolicy::canPerformFactoryActions($user));
    }

    public function test_accepts_std_class_row_from_unified_query(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturn(true);
        $user->method('workRouteIds')->willReturn([5]);

        $row = (object) ['route_parent_zone_id' => 5];

        $this->assertTrue(TransactionCollectionWebPolicy::canPerformFactoryActions($user, $row));
    }
}
