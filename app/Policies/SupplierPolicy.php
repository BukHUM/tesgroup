<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

final class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasWebPermission('suppliers');
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->hasWebPermission('suppliers');
    }

    public function create(User $user): bool
    {
        return $user->hasWebPermission('suppliers');
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->hasWebPermission('suppliers');
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->hasWebPermission('suppliers');
    }
}
