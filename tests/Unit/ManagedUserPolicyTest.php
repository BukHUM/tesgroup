<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Role;
use App\Models\User;
use App\Policies\ManagedUserPolicy;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class ManagedUserPolicyTest extends TestCase
{
    public function test_users_permission_can_view_any_and_create(): void
    {
        $actor = $this->actor(['users' => true], 5000);
        $policy = new ManagedUserPolicy;

        $this->assertTrue($policy->viewAny($actor));
        $this->assertTrue($policy->create($actor));
    }

    public function test_lower_hierarchy_cannot_manage_higher_privileged_target(): void
    {
        $actor = $this->actor(['users' => true], 3000, 'Staff');
        $target = $this->actor([], 100000, 'Admin');
        $target->id = 2;
        $actor->id = 1;

        $policy = new ManagedUserPolicy;

        $this->assertFalse($policy->update($actor, $target));
        $this->assertFalse($policy->delete($actor, $target));
    }

    public function test_same_user_can_view_self(): void
    {
        $actor = $this->actor(['users' => true], 3000);
        $actor->id = 7;

        $policy = new ManagedUserPolicy;

        $this->assertTrue($policy->view($actor, $actor));
        $this->assertTrue($policy->update($actor, $actor));
    }

    /**
     * @param  array<string, bool>  $webPermissions
     */
    private function actor(array $webPermissions, int $hierarchyLevel, string $roleName = 'Staff'): User
    {
        $user = new User;
        $user->setRelation('activeRoles', new Collection([
            new Role([
                'name' => $roleName,
                'inactive' => 0,
                'web_permissions' => $webPermissions,
                'hierarchy_level' => $hierarchyLevel,
            ]),
        ]));

        return $user;
    }
}
