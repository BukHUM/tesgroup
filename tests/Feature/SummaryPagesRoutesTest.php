<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SummaryPagesRoutesTest extends TestCase
{
    public function test_line_id_and_mobile_device_summary_routes_exist(): void
    {
        $this->assertTrue(Route::has('hospitals.line-ids'));
        $this->assertTrue(Route::has('users.mobile-devices'));

        $uris = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();
        $this->assertContains('hospitals/line-ids', $uris);
        $this->assertContains('users/mobile-devices', $uris);
    }
}
