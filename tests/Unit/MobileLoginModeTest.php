<?php

namespace Tests\Unit;

use App\Support\MobileLoginMode;
use PHPUnit\Framework\TestCase;

class MobileLoginModeTest extends TestCase
{
    public function test_normalize_defaults_to_both(): void
    {
        $this->assertSame(MobileLoginMode::BOTH, MobileLoginMode::normalize(null));
        $this->assertSame(MobileLoginMode::BOTH, MobileLoginMode::normalize('invalid'));
    }

    public function test_allows_imei_and_password_by_mode(): void
    {
        $this->assertTrue(MobileLoginMode::allowsImei(MobileLoginMode::IMEI));
        $this->assertFalse(MobileLoginMode::allowsPassword(MobileLoginMode::IMEI));

        $this->assertFalse(MobileLoginMode::allowsImei(MobileLoginMode::USERNAME));
        $this->assertTrue(MobileLoginMode::allowsPassword(MobileLoginMode::USERNAME));

        $this->assertTrue(MobileLoginMode::allowsImei(MobileLoginMode::BOTH));
        $this->assertTrue(MobileLoginMode::allowsPassword(MobileLoginMode::BOTH));
    }
}
