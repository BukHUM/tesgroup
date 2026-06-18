<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserWorkRouteRoutesTest extends TestCase
{
    public function test_user_import_routes_are_registered(): void
    {
        $this->assertTrue(Route::has('users.export'));
        $this->assertTrue(Route::has('users.import.preview'));
        $this->assertTrue(Route::has('users.import'));
        $this->assertFalse(Route::has('users.export-work-routes'));
    }
}
