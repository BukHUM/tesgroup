<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use App\Policies\TransactionPolicy;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class TransactionPolicyTest extends TestCase
{
    public function test_transactions_permission_allows_crud(): void
    {
        $user = $this->userWithPermissions(['transactions' => true]);
        $transaction = $this->transactionStub();
        $policy = new TransactionPolicy;

        $this->assertTrue($policy->viewAny($user));
        $this->assertTrue($policy->view($user, $transaction));
        $this->assertTrue($policy->create($user));
        $this->assertTrue($policy->update($user, $transaction));
        $this->assertTrue($policy->delete($user, $transaction));
    }

    public function test_without_permission_is_denied(): void
    {
        $user = $this->userWithPermissions(['hospitals' => true]);
        $transaction = $this->transactionStub();
        $policy = new TransactionPolicy;

        $this->assertFalse($policy->viewAny($user));
        $this->assertFalse($policy->view($user, $transaction));
        $this->assertFalse($policy->create($user));
        $this->assertFalse($policy->update($user, $transaction));
        $this->assertFalse($policy->delete($user, $transaction));
    }

    private function transactionStub(): Transaction
    {
        $transaction = new Transaction;
        $transaction->id = 1;

        return $transaction;
    }

    /**
     * @param  array<string, bool>  $webPermissions
     */
    private function userWithPermissions(array $webPermissions): User
    {
        $user = new User;
        $roles = new Collection([
            new Role([
                'name' => 'Staff',
                'inactive' => 0,
                'web_permissions' => $webPermissions,
                'hierarchy_level' => 1000,
            ]),
        ]);
        $user->setRelation('activeRoles', $roles);

        return $user;
    }
}
