<?php

namespace Tests\Unit;

use App\Models\MyUser;
use App\Models\User;
use App\Services\Mobile\MobileAuthUserResolver;
use Tests\TestCase;

class MobileAuthUserResolverTest extends TestCase
{
    public function test_passthrough_user_instance(): void
    {
        $user = new User;
        $user->id = 99;

        $this->assertSame($user, MobileAuthUserResolver::toUser($user));
        $this->assertTrue(method_exists($user, 'workRouteIds'));
    }

    public function test_null_auth_returns_null(): void
    {
        $this->assertNull(MobileAuthUserResolver::toUser(null));
    }

    public function test_my_user_does_not_implement_work_route_ids(): void
    {
        $this->assertFalse(method_exists(MyUser::class, 'workRouteIds'));
        $this->assertTrue(method_exists(User::class, 'workRouteIds'));
    }
}
