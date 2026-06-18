<?php

namespace Tests\Unit;

use App\Models\Department;
use App\Models\User;
use Tests\TestCase;

class UserPrivilegeEscalationTest extends TestCase
{
    public function test_non_admin_cannot_select_adm_department(): void
    {
        $actor = $this->getMockBuilder(User::class)
            ->onlyMethods(['isAdmin'])
            ->getMock();
        $actor->method('isAdmin')->willReturn(false);

        $department = new Department([
            'dep_id' => 'ADM',
            'dep_name' => 'Administration',
            'note' => 'แผนกบริหาร',
        ]);

        $this->assertFalse($actor->canSelectDepartmentForUser($department));
    }

    public function test_non_admin_cannot_assign_departments_to_self(): void
    {
        $actor = $this->getMockBuilder(User::class)
            ->onlyMethods(['isAdmin', 'isSameUser', 'hasWebPermission'])
            ->getMock();
        $actor->method('isAdmin')->willReturn(false);
        $target = new User(['id' => 42]);
        $actor->method('isSameUser')->willReturnCallback(
            fn (User $other) => (int) $other->id === 42
        );

        $this->assertFalse($actor->canAssignDepartmentsToUser($target));
    }

    public function test_user_with_users_permission_can_assign_departments_to_others(): void
    {
        $actor = $this->getMockBuilder(User::class)
            ->onlyMethods(['isAdmin', 'isSameUser', 'hasWebPermission'])
            ->getMock();
        $actor->method('isAdmin')->willReturn(false);
        $actor->method('isSameUser')->willReturn(false);
        $actor->method('hasWebPermission')->willReturnCallback(
            fn (string $key) => $key === 'users'
        );
        $target = new User(['id' => 99]);

        $this->assertTrue($actor->canAssignDepartmentsToUser($target));
    }

    public function test_user_cannot_change_own_account_status(): void
    {
        $actor = $this->getMockBuilder(User::class)
            ->onlyMethods(['isAdmin', 'isSameUser', 'canWebManageWebUser'])
            ->getMock();
        $actor->method('isAdmin')->willReturn(false);
        $target = new User(['id' => 7]);
        $actor->method('isSameUser')->willReturn(true);

        $this->assertFalse($actor->canChangeAccountStatusForUser($target));
    }

    public function test_admin_can_change_any_account_status(): void
    {
        $actor = $this->getMockBuilder(User::class)
            ->onlyMethods(['isAdmin', 'isSameUser', 'canWebManageWebUser'])
            ->getMock();
        $actor->method('isAdmin')->willReturn(true);
        $target = new User(['id' => 7]);

        $this->assertTrue($actor->canChangeAccountStatusForUser($target));
    }

    public function test_department_with_restricted_note_is_not_selectable(): void
    {
        $actor = $this->getMockBuilder(User::class)
            ->onlyMethods(['isAdmin'])
            ->getMock();
        $actor->method('isAdmin')->willReturn(false);

        $department = new Department([
            'dep_id' => '401',
            'dep_name' => 'ฝ่ายบริหาร',
            'note' => 'ไม่ให้ผู้ใช้เลือกตำแหน่งนี้',
        ]);

        $this->assertFalse($actor->canSelectDepartmentForUser($department));
    }
}
