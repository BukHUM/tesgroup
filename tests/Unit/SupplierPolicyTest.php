<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Policies\SupplierPolicy;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class SupplierPolicyTest extends TestCase
{
    public function test_suppliers_permission_allows_crud(): void
    {
        $user = $this->userWithPermissions(['suppliers' => true]);
        $supplier = $this->supplierStub();
        $policy = new SupplierPolicy;

        $this->assertTrue($policy->viewAny($user));
        $this->assertTrue($policy->view($user, $supplier));
        $this->assertTrue($policy->create($user));
        $this->assertTrue($policy->update($user, $supplier));
        $this->assertTrue($policy->delete($user, $supplier));
    }

    public function test_without_permission_is_denied(): void
    {
        $user = $this->userWithPermissions(['cars' => true]);
        $policy = new SupplierPolicy;

        $this->assertFalse($policy->viewAny($user));
        $this->assertFalse($policy->create($user));
    }

    private function supplierStub(): Supplier
    {
        $supplier = new Supplier;
        $supplier->id = 1;

        return $supplier;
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
