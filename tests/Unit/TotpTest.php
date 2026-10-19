<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Totp;
use Tests\TestCase;

final class TotpTest extends TestCase
{
    public function test_generates_and_verifies_code(): void
    {
        $secret = Totp::generateSecret();
        $code = Totp::codeAt($secret);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue(Totp::verify($secret, $code));
        $this->assertFalse(Totp::verify($secret, '000000'));
    }

    public function test_otpauth_uri_contains_secret(): void
    {
        $uri = Totp::otpAuthUri('JBSWY3DPEHPK3PXP', 'admin@example.com');

        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $uri);
    }
}
