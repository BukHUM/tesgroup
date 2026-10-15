<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksWebPermission
{
    /**
     * @return string|list<string>
     */
    abstract protected function permissionKeys(): string|array;

    public function viewAny(User $user): bool
    {
        return $this->allows($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->allows($user);
    }

    public function create(User $user): bool
    {
        return $this->allows($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user);
    }

    private function allows(User $user): bool
    {
        $keys = (array) $this->permissionKeys();

        return $user->hasAnyWebPermission($keys);
    }
}
