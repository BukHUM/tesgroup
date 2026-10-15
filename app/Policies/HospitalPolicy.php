<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Hospital;
use App\Models\User;

final class HospitalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasWebPermission('hospitals');
    }

    public function view(User $user, Hospital $hospital): bool
    {
        return $user->hasWebPermission('hospitals');
    }

    public function create(User $user): bool
    {
        return $user->hasWebPermission('hospitals');
    }

    public function update(User $user, Hospital $hospital): bool
    {
        return $user->hasWebPermission('hospitals');
    }

    public function delete(User $user, Hospital $hospital): bool
    {
        return $user->hasWebPermission('hospitals');
    }
}
