<?php

namespace App\Services\Mobile;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Sanctum returns {@see \App\Models\MyUser} for mobile tokens; scope/stats use {@see User}.
 */
final class MobileAuthUserResolver
{
    public static function toUser(?Authenticatable $auth): ?User
    {
        if ($auth === null) {
            return null;
        }

        if ($auth instanceof User) {
            return $auth;
        }

        $id = (int) ($auth->getAuthIdentifier() ?? 0);
        if ($id <= 0) {
            return null;
        }

        return User::query()->find($id);
    }
}
