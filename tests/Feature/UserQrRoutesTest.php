<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserQrRoutesTest extends TestCase
{
    public function test_employee_qr_web_routes_are_registered(): void
    {
        $this->assertTrue(Route::has('users.print-qr-pdf'));
        $this->assertTrue(Route::has('users.generate-qr'));
        $this->assertTrue(Route::has('users.rotate-qr'));
        $this->assertTrue(Route::has('users.print-qr'));
    }
}
