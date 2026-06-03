<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileAuthUserResolver;
use Tests\TestCase;

class MobileAuthUserResolverTest extends TestCase
{
    public function test_returns_same_instance_when_already_user(): void
    {
        $user = new User;
        $user->id = 99;

        $this->assertSame($user, MobileAuthUserResolver::toUser($user));
    }

    public function test_null_auth_returns_null(): void
    {
        $this->assertNull(MobileAuthUserResolver::toUser(null));
    }
}
