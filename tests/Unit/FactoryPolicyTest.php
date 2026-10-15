<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Factory;
use App\Models\Role;
use App\Models\User;
use App\Policies\FactoryPolicy;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class FactoryPolicyTest extends TestCase
{
    public function test_factories_permission_allows_crud(): void
    {
        $user = $this->userWithPermissions(['factories' => true]);
        $factory = $this->factoryStub();
        $policy = new FactoryPolicy;

        $this->assertTrue($policy->viewAny($user));
        $this->assertTrue($policy->view($user, $factory));
        $this->assertTrue($policy->create($user));
        $this->assertTrue($policy->update($user, $factory));
        $this->assertTrue($policy->delete($user, $factory));
    }

    public function test_without_permission_is_denied(): void
    {
        $user = $this->userWithPermissions(['hospitals' => true]);
        $factory = $this->factoryStub();
        $policy = new FactoryPolicy;

        $this->assertFalse($policy->viewAny($user));
        $this->assertFalse($policy->update($user, $factory));
    }

    private function factoryStub(): Factory
    {
        $factory = new Factory;
        $factory->id = 1;

        return $factory;
    }

    /**
     * @param  array<string, bool>  $webPermissions
     */
    private function userWithPermissions(array $webPermissions): User
    {
        $user = new User;
        $user->setRelation('activeRoles', new Collection([
            new Role([
                'name' => 'Staff',
                'inactive' => 0,
                'web_permissions' => $webPermissions,
                'hierarchy_level' => 1000,
            ]),
        ]));

        return $user;
    }
}
