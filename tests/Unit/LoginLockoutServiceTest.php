<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\AppSettingService;
use App\Services\LoginLockoutService;
use App\Support\SecuritySettings;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class LoginLockoutServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login-lockout:locktest@example.com|127.0.0.1');
    }

    public function test_locks_after_max_failures(): void
    {
        $settings = $this->createMock(AppSettingService::class);
        $settings->method('warmUp')->willReturnCallback(static function (): void {});
        $settings->method('getInt')->willReturnCallback(static function (string $key, int $default): int {
            return match ($key) {
                SecuritySettings::MAX_LOGIN_ATTEMPTS => 3,
                SecuritySettings::LOCKOUT_MINUTES => 15,
                default => $default,
            };
        });
        $settings->method('get')->willReturn('0');

        $lockout = new LoginLockoutService($settings);
        $id = 'locktest@example.com';
        $ip = '127.0.0.1';

        $lockout->hitFailure($id, $ip);
        $lockout->hitFailure($id, $ip);
        $lockout->ensureNotLocked($id, $ip);

        $lockout->hitFailure($id, $ip);

        $this->expectException(ValidationException::class);
        $lockout->ensureNotLocked($id, $ip);
    }

    public function test_clear_allows_login_again(): void
    {
        $settings = $this->createMock(AppSettingService::class);
        $settings->method('warmUp')->willReturnCallback(static function (): void {});
        $settings->method('getInt')->willReturnCallback(static function (string $key, int $default): int {
            return match ($key) {
                SecuritySettings::MAX_LOGIN_ATTEMPTS => 2,
                SecuritySettings::LOCKOUT_MINUTES => 15,
                default => $default,
            };
        });
        $settings->method('get')->willReturn('0');

        $lockout = new LoginLockoutService($settings);
        $id = 'locktest@example.com';
        $ip = '127.0.0.1';

        $lockout->hitFailure($id, $ip);
        $lockout->hitFailure($id, $ip);
        $lockout->clear($id, $ip);
        $lockout->ensureNotLocked($id, $ip);

        $this->assertTrue(true);
    }
}
