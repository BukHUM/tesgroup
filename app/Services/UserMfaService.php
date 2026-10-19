<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\Totp;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class UserMfaService
{
    public const PENDING_SECRET_KEY = 'mfa.pending_secret';

    public const PENDING_USER_KEY = 'mfa.pending_user_id';

    public const PENDING_REMEMBER_KEY = 'mfa.remember';

    /**
     * @return array{secret: string, otpauth_uri: string, qr_data_uri: string}
     */
    public function beginEnrollment(User $user): array
    {
        $secret = Totp::generateSecret();
        session([self::PENDING_SECRET_KEY => $secret]);

        return $this->enrollmentPayload($user, $secret);
    }

    /**
     * @return array{secret: string, otpauth_uri: string, qr_data_uri: string}|null
     */
    public function pendingEnrollment(User $user): ?array
    {
        $secret = (string) session(self::PENDING_SECRET_KEY, '');
        if ($secret === '') {
            return null;
        }

        return $this->enrollmentPayload($user, $secret);
    }

    /**
     * @return array{secret: string, otpauth_uri: string, qr_data_uri: string}
     */
    private function enrollmentPayload(User $user, string $secret): array
    {
        $account = $user->email ?: $user->uname ?: ('user-'.$user->id);
        $uri = Totp::otpAuthUri($secret, (string) $account);

        return [
            'secret' => $secret,
            'otpauth_uri' => $uri,
            'qr_data_uri' => $this->qrDataUri($uri),
        ];
    }

    /**
     * @return list<string> plain recovery codes (show once)
     */
    public function confirmEnrollment(User $user, string $code): array
    {
        $secret = (string) session(self::PENDING_SECRET_KEY, '');
        if ($secret === '' || ! Totp::verify($secret, $code)) {
            throw ValidationException::withMessages([
                'code' => 'รหัสไม่ถูกต้องหรือหมดเวลาแล้ว — สแกน QR ใหม่แล้วลองอีกครั้ง',
            ]);
        }

        $plainCodes = $this->generateRecoveryCodes();
        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_confirmed_at' => now(),
            'mfa_recovery_codes' => $this->hashRecoveryCodes($plainCodes),
        ])->save();

        session()->forget(self::PENDING_SECRET_KEY);

        return $plainCodes;
    }

    public function disable(User $user, string $password): void
    {
        if (! Hash::check($password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'รหัสผ่านไม่ถูกต้อง',
            ]);
        }

        $user->forceFill([
            'mfa_secret' => null,
            'mfa_confirmed_at' => null,
            'mfa_recovery_codes' => null,
        ])->save();

        session()->forget(self::PENDING_SECRET_KEY);
    }

    public function verifyLoginCode(User $user, string $code): bool
    {
        $secret = (string) $user->mfa_secret;
        if ($secret === '') {
            return false;
        }

        if (Totp::verify($secret, $code)) {
            return true;
        }

        return $this->consumeRecoveryCode($user, $code);
    }

    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $code = strtoupper(preg_replace('/\s+/', '', $code) ?? '');
        $hashes = $user->mfa_recovery_codes;
        if (! is_array($hashes) || $hashes === []) {
            return false;
        }

        foreach ($hashes as $index => $hash) {
            if (! is_string($hash)) {
                continue;
            }
            if (Hash::check($code, $hash)) {
                unset($hashes[$index]);
                $user->forceFill([
                    'mfa_recovery_codes' => array_values($hashes),
                ])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user, string $password): array
    {
        if (! Hash::check($password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'รหัสผ่านไม่ถูกต้อง',
            ]);
        }
        if (! $user->hasMfaEnabled()) {
            throw ValidationException::withMessages([
                'password' => 'ยังไม่ได้เปิดยืนยันตัวตนสองขั้นตอน',
            ]);
        }

        $plainCodes = $this->generateRecoveryCodes();
        $user->forceFill([
            'mfa_recovery_codes' => $this->hashRecoveryCodes($plainCodes),
        ])->save();

        return $plainCodes;
    }

    /**
     * @return list<string>
     */
    private function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(4).'-'.Str::random(4));
        }

        return $codes;
    }

    /**
     * @param  list<string>  $plain
     * @return list<string>
     */
    private function hashRecoveryCodes(array $plain): array
    {
        return array_map(static fn (string $code): string => Hash::make($code), $plain);
    }

    private function qrDataUri(string $payload): string
    {
        if (! extension_loaded('gd')) {
            return '';
        }

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 6,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (string) (new QRCode($options))->render($payload);
    }
}
