<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use App\Services\AppSettingService;
use Carbon\Carbon;

final class MfaPolicy
{
    public const MODE_OFF = 'off';

    public const MODE_ADMINS = 'admins';

    public function __construct(
        private readonly AppSettingService $settings,
    ) {}

    public function enforceMode(): string
    {
        SecuritySettings::warmUp($this->settings);
        $mode = (string) $this->settings->get(SecuritySettings::MFA_ENFORCE_MODE, self::MODE_OFF);

        return in_array($mode, [self::MODE_OFF, self::MODE_ADMINS], true) ? $mode : self::MODE_OFF;
    }

    public function graceDays(): int
    {
        SecuritySettings::warmUp($this->settings);

        return max(0, min(90, $this->settings->getInt(SecuritySettings::MFA_GRACE_DAYS, SecuritySettings::DEFAULT_MFA_GRACE_DAYS)));
    }

    public function enforceStartedAt(): ?Carbon
    {
        SecuritySettings::warmUp($this->settings);
        $raw = $this->settings->get(SecuritySettings::MFA_ENFORCE_STARTED_AT, '');
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    public function appliesTo(User $user): bool
    {
        return match ($this->enforceMode()) {
            self::MODE_ADMINS => $user->hasAnyWebPermission(['settings']),
            default => false,
        };
    }

    public function graceEndsAt(): ?Carbon
    {
        $started = $this->enforceStartedAt();
        if ($started === null) {
            return null;
        }

        return $started->copy()->addDays($this->graceDays());
    }

    public function isWithinGrace(): bool
    {
        if ($this->enforceMode() === self::MODE_OFF) {
            return true;
        }

        $ends = $this->graceEndsAt();
        if ($ends === null) {
            return true;
        }

        return now()->lte($ends);
    }

    /** Must finish MFA setup before using the rest of the app. */
    public function mustCompleteSetup(User $user): bool
    {
        if (! $this->appliesTo($user)) {
            return false;
        }
        if ($user->hasMfaEnabled()) {
            return false;
        }

        return ! $this->isWithinGrace();
    }

    /** Show soft nudge (still can use the app). */
    public function shouldNudge(User $user): bool
    {
        if (! $this->appliesTo($user) || $user->hasMfaEnabled()) {
            return false;
        }

        return $this->isWithinGrace();
    }
}
