<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\Role;
use App\Models\User;
use App\Policies\HospitalPolicy;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class HospitalPolicyTest extends TestCase
{
    public function test_hospitals_permission_allows_crud(): void
    {
        $user = $this->userWithPermissions(['hospitals' => true]);
        $hospital = $this->hospitalStub();
        $policy = new HospitalPolicy;

        $this->assertTrue($policy->viewAny($user));
        $this->assertTrue($policy->view($user, $hospital));
        $this->assertTrue($policy->create($user));
        $this->assertTrue($policy->update($user, $hospital));
        $this->assertTrue($policy->delete($user, $hospital));
    }

    public function test_without_permission_is_denied(): void
    {
        $user = $this->userWithPermissions(['transactions' => true]);
        $hospital = $this->hospitalStub();
        $policy = new HospitalPolicy;

        $this->assertFalse($policy->viewAny($user));
        $this->assertFalse($policy->view($user, $hospital));
        $this->assertFalse($policy->create($user));
        $this->assertFalse($policy->update($user, $hospital));
        $this->assertFalse($policy->delete($user, $hospital));
    }

    public function test_admin_bypasses_via_has_web_permission(): void
    {
        $user = $this->userWithRoles(['Admin']);
        $hospital = $this->hospitalStub();
        $policy = new HospitalPolicy;

        $this->assertTrue($policy->viewAny($user));
        $this->assertTrue($policy->update($user, $hospital));
    }

    private function hospitalStub(): Hospital
    {
        $hospital = new Hospital;
        $hospital->id = 1;

        return $hospital;
    }

    /**
     * @param  array<string, bool>  $webPermissions
     */
    private function userWithPermissions(array $webPermissions): User
    {
        return $this->userWithRoles(['Staff'], $webPermissions);
    }

    /**
     * @param  list<string>  $roleNames
     * @param  array<string, bool>  $webPermissions
     */
    private function userWithRoles(array $roleNames, array $webPermissions = []): User
    {
        $user = new User;
        $roles = new Collection(array_map(
            fn (string $name) => new Role([
                'name' => $name,
                'inactive' => 0,
                'web_permissions' => $webPermissions,
                'hierarchy_level' => 1000,
            ]),
            $roleNames
        ));
        $user->setRelation('activeRoles', $roles);

        return $user;
    }
}
