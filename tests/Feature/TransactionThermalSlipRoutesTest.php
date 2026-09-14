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
        $this->assertStringContainsString('canPrintOperationalDocuments', $blade);
        $this->assertStringContainsString('$canPrintDocs', $blade);
        $this->assertStringContainsString("route('transactions.thermal-slip'", $blade);
        $this->assertStringContainsString('สลิป Thermal', $blade);
        $this->assertMatchesRegularExpression('/^\s*ตช\.\s*$/m', $blade);
        $this->assertStringContainsString('ใบตรวจรับน้ำหนัก', $blade);
        $this->assertStringNotContainsString('ใบตรวจรับน้ำหนักรายถัง', $blade);
        $this->assertStringNotContainsString('ตช.01/1 เท่านั้น', $blade);
        $this->assertStringNotContainsString('ตช. ทั้ง 6 ฉบับ', $blade);
    }

    public function test_thermal_slip_preview_blade_has_variant_toggle(): void
    {
        $blade = file_get_contents(resource_path('views/transactions/thermal-slip.blade.php'));

        $this->assertNotFalse($blade);
        $this->assertStringContainsString('ฉบับย่อ', $blade);
        $this->assertStringContainsString('ฉบับเต็ม', $blade);
        $this->assertStringContainsString('$summaryUrl', $blade);
        $this->assertStringContainsString('$fullUrl', $blade);
        $this->assertStringContainsString('tes-thermal-slip-preview', $blade);
        $this->assertStringContainsString('tes-thermal-slip-chrome', $blade);
        $this->assertStringContainsString('@media print', $blade);
        $this->assertStringContainsString('translateX(-50%)', $blade);
        $this->assertStringContainsString('overflow: hidden', $blade);
        $this->assertStringContainsString('position: fixed', $blade);
    }
}
