<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileAuthService;
use PHPUnit\Framework\TestCase;

class MobileAuthServiceTest extends TestCase
{
    public function test_parse_login_coordinates_accepts_valid_pair(): void
    {
        [$lat, $lng] = MobileAuthService::parseLoginCoordinates('13.7563', '100.5018');

        $this->assertSame(13.7563, $lat);
        $this->assertSame(100.5018, $lng);
    }

    public function test_parse_login_coordinates_rejects_invalid(): void
    {
        $this->assertSame([null, null], MobileAuthService::parseLoginCoordinates('', '100'));
        $this->assertSame([null, null], MobileAuthService::parseLoginCoordinates('999', '100'));
    }

    public function test_login_method_label(): void
    {
        $this->assertSame('IMEI', MobileAuthService::loginMethodLabel('imei'));
        $this->assertSame('รหัสพนักงาน', MobileAuthService::loginMethodLabel('password'));
        $this->assertSame('—', MobileAuthService::loginMethodLabel(null));
    }
}
