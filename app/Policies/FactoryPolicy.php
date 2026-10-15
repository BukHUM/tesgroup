<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Factory;
use App\Models\User;

final class FactoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasWebPermission('factories');
    }

    public function view(User $user, Factory $factory): bool
    {
        return $user->hasWebPermission('factories');
    }

    public function create(User $user): bool
    {
        return $user->hasWebPermission('factories');
    }

    public function update(User $user, Factory $factory): bool
    {
        return $user->hasWebPermission('factories');
    }

    public function delete(User $user, Factory $factory): bool
    {
        return $user->hasWebPermission('factories');
    }
}
