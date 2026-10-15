<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Policy for managing other users (web users module).
 * Named ManagedUserPolicy to avoid clashing with framework auth User expectations.
 */
final class ManagedUserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasAnyWebPermission(['users', 'user']);
    }

    public function view(User $actor, User $target): bool
    {
        return $this->viewAny($actor) && $actor->canWebManageWebUser($target);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->viewAny($actor) && $actor->canWebManageWebUser($target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->viewAny($actor) && $actor->canWebManageWebUser($target);
    }
}
