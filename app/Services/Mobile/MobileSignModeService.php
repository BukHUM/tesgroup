<?php

namespace App\Services\Mobile;

use App\Models\Hospital;
use App\Services\AppSettingService;

/**
 * Global mobile sign/confirm modes per workflow section.
 */
class MobileSignModeService
{
    public const MODE_SIGNATURE = 'signature';

    public const MODE_PIN = 'pin';

    public const MODE_NONE = 'none';

    public const MODE_INHERIT = 'inherit';

    /** Placeholder stored in tb_transaction_sign.sign_image for app-user auto-confirm. */
    public const AUTO_SIGN_IMAGE_PLACEHOLDER = '__APP_USER__';

    public function __construct(
        private readonly AppSettingService $settings,
    ) {}

    public function tesMode(): string
    {
        return $this->modeForKey('mobile_sign_mode_tes', 'tes');
    }

    public function customerMode(): string
    {
        return $this->modeForKey('mobile_sign_mode_customer', 'customer');
    }

    public function facMode(): string
    {
        return $this->modeForKey('mobile_sign_mode_fac', 'fac');
    }

    public function customerModeForHospital(?Hospital $hospital): string
    {
        if ($hospital === null) {
            return $this->customerMode();
        }

        $raw = strtolower(trim((string) ($hospital->customer_sign_mode ?? '')));
        if ($raw === '' || $raw === self::MODE_INHERIT) {
            return $this->customerMode();
        }

        return $this->normalizeMode($raw, 'customer');
    }

    public function customerModeForHospitalId(int $hospitalId): string
    {
        if ($hospitalId < 1) {
            return $this->customerMode();
        }

        $hospital = Hospital::query()
            ->select(['id', 'customer_sign_mode'])
            ->where('id', $hospitalId)
            ->where('inactive', 0)
            ->first();

        return $this->customerModeForHospital($hospital);
    }

    public function customerModeForTransactionId(int $transactionId): string
    {
        if ($transactionId < 1) {
            return $this->customerMode();
        }

        $hospitalId = (int) (\Illuminate\Support\Facades\DB::table('tb_transaction')
            ->where('id', $transactionId)
            ->where('inactive', 0)
            ->value('hospital_id') ?? 0);

        return $this->customerModeForHospitalId($hospitalId);
    }

    /**
     * @return array{tes: string, customer: string, fac: string}
     */
    public function toApiPayload(): array
    {
        return [
            'tes' => $this->tesMode(),
            'customer' => $this->customerMode(),
            'fac' => $this->facMode(),
        ];
    }

    public function isAutoSignImage(?string $signImage): bool
    {
        return trim((string) $signImage) === self::AUTO_SIGN_IMAGE_PLACEHOLDER;
    }

    public function normalizeMode(string $raw, string $section): string
    {
        $allowed = (array) config("mobile.sign_modes.{$section}", config('mobile.sign_modes.all', []));
        $mode = strtolower(trim($raw));

        if (! in_array($mode, $allowed, true)) {
            $defaults = (array) config('mobile.defaults', []);

            return match ($section) {
                'customer' => (string) ($defaults['mobile_sign_mode_customer'] ?? self::MODE_PIN),
                'fac' => (string) ($defaults['mobile_sign_mode_fac'] ?? self::MODE_SIGNATURE),
                default => (string) ($defaults['mobile_sign_mode_tes'] ?? self::MODE_SIGNATURE),
            };
        }

        return $mode;
    }

    public function saveFromInput(array $input): void
    {
        $this->settings->set(
            'mobile_sign_mode_tes',
            $this->normalizeMode((string) ($input['mobile_sign_mode_tes'] ?? ''), 'tes'),
        );
        $this->settings->set(
            'mobile_sign_mode_customer',
            $this->normalizeMode((string) ($input['mobile_sign_mode_customer'] ?? ''), 'customer'),
        );
        $this->settings->set(
            'mobile_sign_mode_fac',
            $this->normalizeMode((string) ($input['mobile_sign_mode_fac'] ?? ''), 'fac'),
        );
    }

    private function modeForKey(string $key, string $section): string
    {
        $defaults = (array) config('mobile.defaults', []);
        $default = match ($section) {
            'customer' => (string) ($defaults['mobile_sign_mode_customer'] ?? self::MODE_PIN),
            'fac' => (string) ($defaults['mobile_sign_mode_fac'] ?? self::MODE_SIGNATURE),
            default => (string) ($defaults['mobile_sign_mode_tes'] ?? self::MODE_SIGNATURE),
        };

        return $this->normalizeMode((string) $this->settings->get($key, $default), $section);
    }
}
