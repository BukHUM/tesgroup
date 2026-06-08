<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MobileImeiLoginRouteTest extends TestCase
{
    public function test_auth_login_imei_path_exists(): void
    {
        $match = collect(Route::getRoutes())->first(function ($route) {
            return $route->uri() === 'api/auth/login-imei'
                && in_array('POST', $route->methods(), true);
        });

        $this->assertNotNull($match);
    }
}
