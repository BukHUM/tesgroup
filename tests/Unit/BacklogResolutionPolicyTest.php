<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\BacklogResolutionPolicy;
use Tests\TestCase;

class BacklogResolutionPolicyTest extends TestCase
{
    public function test_admin_can_resolve_backlog(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(true);

        $this->assertTrue(BacklogResolutionPolicy::canResolve($user));
    }

    public function test_field_collection_staff_only_cannot_resolve(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturn(false);
        $user->method('departmentIds')->willReturn(['101']);

        $this->assertTrue(BacklogResolutionPolicy::isFieldCollectionStaffOnly($user));
        $this->assertFalse(BacklogResolutionPolicy::canResolve($user));
    }

    public function test_driver_only_cannot_resolve(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturn(false);
        $user->method('departmentIds')->willReturn(['501']);

        $this->assertFalse(BacklogResolutionPolicy::canResolve($user));
    }

    public function test_factory_staff_with_transactions_permission_can_resolve(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturnCallback(
            fn (string $key) => $key === 'transactions'
        );
        $user->method('departmentIds')->willReturn(['201']);

        $this->assertFalse(BacklogResolutionPolicy::isFieldCollectionStaffOnly($user));
        $this->assertTrue(BacklogResolutionPolicy::canResolve($user));
    }

    public function test_explicit_backlog_resolve_permission_overrides_field_staff(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturnCallback(
            fn (string $key) => $key === 'backlog_resolve'
        );
        $user->method('departmentIds')->willReturn(['501']);

        $this->assertTrue(BacklogResolutionPolicy::canResolve($user));
    }

    public function test_admin_can_force_cancel_in_progress(): void
    {
        $admin = $this->createMock(User::class);
        $admin->method('isAdmin')->willReturn(true);
        $admin->method('departmentIds')->willReturn(['201']);
        $this->assertTrue(BacklogResolutionPolicy::canForceCancelInProgress($admin));

        $staff = $this->createMock(User::class);
        $staff->method('isAdmin')->willReturn(false);
        $staff->method('departmentIds')->willReturn(['101']);
        $this->assertFalse(BacklogResolutionPolicy::canForceCancelInProgress($staff));
    }

    public function test_factory_ops_user_can_resolve_and_force_cancel_without_transactions_permission(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturn(false);
        $user->method('bypassesMobileEmployeeScope')->willReturn(false);
        $user->method('departmentIds')->willReturn(['201']);

        $this->assertTrue(BacklogResolutionPolicy::canResolve($user));
        $this->assertTrue(BacklogResolutionPolicy::canForceCancelInProgress($user));
    }

    public function test_dual_role_field_and_factory_can_resolve_when_has_transactions(): void
    {
        $user = $this->createMock(User::class);
        $user->method('isAdmin')->willReturn(false);
        $user->method('hasWebPermission')->willReturnCallback(
            fn (string $key) => $key === 'transactions'
        );
        $user->method('departmentIds')->willReturn(['101', '201']);

        $this->assertFalse(BacklogResolutionPolicy::isFieldCollectionStaffOnly($user));
        $this->assertTrue(BacklogResolutionPolicy::canResolve($user));
    }
}
