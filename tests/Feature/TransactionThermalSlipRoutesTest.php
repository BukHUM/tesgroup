<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TransactionThermalSlipRoutesTest extends TestCase
{
    public function test_thermal_slip_routes_exist(): void
    {
        $uris = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();

        $this->assertContains('transactions/{transaction}/thermal-slip', $uris);
        $this->assertContains('transactions/{transaction}/thermal-slip/image', $uris);
        $this->assertContains('transactions/{transaction}/thermal-slip/download', $uris);
    }

    public function test_show_header_print_menu_includes_thermal_slip(): void
    {
        $blade = file_get_contents(resource_path('views/transactions/partials/show-header.blade.php'));

        $this->assertNotFalse($blade);
        $this->assertStringContainsString("route('transactions.thermal-slip'", $blade);
        $this->assertStringContainsString('สลิป thermal (เหมือนแอป)', $blade);
    }
}
