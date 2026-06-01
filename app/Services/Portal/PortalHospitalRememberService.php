<?php

namespace App\Services\Portal;

use App\Support\PortalSession;
use Illuminate\Support\Facades\Cookie;

class PortalHospitalRememberService
{
    private const COOKIE_NAME = 'portal_last_hospital';

    public function subjectKey(): ?string
    {
        $authType = session(PortalSession::KEY_AUTH_TYPE);
        if ($authType === 'line') {
            $lineId = session(PortalSession::KEY_LINE_USER_ID);
            if (is_string($lineId) && $lineId !== '') {
                return 'line:'.$lineId;
            }
        }

        if ($authType === 'web') {
            $email = session(PortalSession::KEY_EMAIL);
            if (is_string($email) && $email !== '') {
                return 'web:'.strtolower($email);
            }
        }

        return null;
    }

    /**
     * @param  list<int>  $allowedIds
     */
    public function rememberedHospitalId(array $allowedIds): ?int
    {
        if ($allowedIds === []) {
            return null;
        }

        $last = session(PortalSession::KEY_LAST_HOSPITAL_ID);
        if ($last !== null && in_array((int) $last, $allowedIds, true)) {
            return (int) $last;
        }

        $subject = $this->subjectKey();
        $raw = request()->cookie(self::COOKIE_NAME);
        if ($subject === null || ! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $payload = json_decode(decrypt($raw), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($payload) || ($payload['s'] ?? '') !== $subject) {
            return null;
        }

        $id = (int) ($payload['h'] ?? 0);

        return in_array($id, $allowedIds, true) ? $id : null;
    }

    public function remember(int $hospitalId): void
    {
        session([PortalSession::KEY_LAST_HOSPITAL_ID => $hospitalId]);

        $subject = $this->subjectKey();
        if ($subject === null) {
            return;
        }

        Cookie::queue(
            self::COOKIE_NAME,
            encrypt(json_encode(['s' => $subject, 'h' => $hospitalId], JSON_THROW_ON_ERROR)),
            60 * 24 * 365,
            '/',
            null,
            request()->isSecure(),
            true,
            false,
            'lax',
        );
    }

    public function clearCookie(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE_NAME));
    }
}
