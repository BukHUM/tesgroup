<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\AuditLogRecorder;
use App\Support\SecuritySettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class LoginLockoutService
{
    public function __construct(
        private readonly AppSettingService $settings,
    ) {}

    public function ensureNotLocked(string $identifier, ?string $ip): void
    {
        SecuritySettings::warmUp($this->settings);
        $key = $this->key($identifier, $ip);
        $max = SecuritySettings::maxLoginAttempts($this->settings);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $seconds = RateLimiter::availableIn($key);
            $minutes = max(1, (int) ceil($seconds / 60));

            throw ValidationException::withMessages([
                'email' => "ล็อกอินผิดหลายครั้ง — รอประมาณ {$minutes} นาทีแล้วลองใหม่",
            ]);
        }
    }

    public function hitFailure(string $identifier, ?string $ip): void
    {
        SecuritySettings::warmUp($this->settings);
        $key = $this->key($identifier, $ip);
        $max = SecuritySettings::maxLoginAttempts($this->settings);
        $decay = SecuritySettings::lockoutMinutes($this->settings) * 60;

        RateLimiter::hit($key, $decay);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            AuditLogRecorder::recordAccountLocked($identifier, $max, SecuritySettings::lockoutMinutes($this->settings));
            Log::channel('security')->warning('account_locked', [
                'identifier' => $identifier,
                'ip' => $ip,
                'max_attempts' => $max,
            ]);
        }
    }

    public function clear(string $identifier, ?string $ip): void
    {
        RateLimiter::clear($this->key($identifier, $ip));
    }

    private function key(string $identifier, ?string $ip): string
    {
        $id = strtolower(trim($identifier));

        return 'login-lockout:'.$id.'|'.($ip ?? 'unknown');
    }
}
