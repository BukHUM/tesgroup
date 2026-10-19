<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\AppSettingService;

/**
 * Keys + defaults for security policy stored in tb_app_settings.
 */
final class SecuritySettings
{
    public const MAX_LOGIN_ATTEMPTS = 'security.max_login_attempts';

    public const LOCKOUT_MINUTES = 'security.lockout_minutes';

    public const SESSION_TIMEOUT_MINUTES = 'security.session_timeout_minutes';

    public const LOGIN_NOTIFICATIONS = 'security.login_notifications';

    public const MFA_ENFORCE_MODE = 'security.mfa_enforce_mode';

    public const MFA_GRACE_DAYS = 'security.mfa_grace_days';

    public const MFA_ENFORCE_STARTED_AT = 'security.mfa_enforce_started_at';

    public const DEFAULT_MAX_LOGIN_ATTEMPTS = 5;

    public const DEFAULT_LOCKOUT_MINUTES = 15;

    public const DEFAULT_SESSION_TIMEOUT_MINUTES = 120;

    public const DEFAULT_MFA_GRACE_DAYS = 14;

    /**
     * @return array<string, int|string>
     */
    public static function defaults(): array
    {
        return [
            self::MAX_LOGIN_ATTEMPTS => self::DEFAULT_MAX_LOGIN_ATTEMPTS,
            self::LOCKOUT_MINUTES => self::DEFAULT_LOCKOUT_MINUTES,
            self::SESSION_TIMEOUT_MINUTES => self::DEFAULT_SESSION_TIMEOUT_MINUTES,
            self::LOGIN_NOTIFICATIONS => '0',
            self::MFA_ENFORCE_MODE => 'off',
            self::MFA_GRACE_DAYS => self::DEFAULT_MFA_GRACE_DAYS,
            self::MFA_ENFORCE_STARTED_AT => '',
        ];
    }

    public static function warmUp(AppSettingService $settings): void
    {
        $settings->warmUp(self::defaults());
    }

    public static function maxLoginAttempts(AppSettingService $settings): int
    {
        $value = $settings->getInt(self::MAX_LOGIN_ATTEMPTS, self::DEFAULT_MAX_LOGIN_ATTEMPTS);

        return max(3, min(20, $value));
    }

    public static function lockoutMinutes(AppSettingService $settings): int
    {
        $value = $settings->getInt(self::LOCKOUT_MINUTES, self::DEFAULT_LOCKOUT_MINUTES);

        return max(1, min(1440, $value));
    }

    public static function sessionTimeoutMinutes(AppSettingService $settings): int
    {
        $value = $settings->getInt(self::SESSION_TIMEOUT_MINUTES, self::DEFAULT_SESSION_TIMEOUT_MINUTES);

        return max(15, min(480, $value));
    }

    public static function loginNotificationsEnabled(AppSettingService $settings): bool
    {
        return (string) $settings->get(self::LOGIN_NOTIFICATIONS, '0') === '1';
    }
}
