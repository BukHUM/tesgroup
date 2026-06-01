<?php

namespace App\Services\Portal;

use App\Models\PortalPdpaConsent;
use App\Support\PortalSession;
use Illuminate\Support\Facades\Request;

class PortalPdpaService
{
    public function isRequired(): bool
    {
        return (bool) config('portal.pdpa.enabled', true);
    }

    public function currentVersion(): string
    {
        return (string) config('portal.pdpa.version', '2026-06-01');
    }

    public function policyUrl(): ?string
    {
        $url = config('portal.pdpa.policy_url');

        return is_string($url) && trim($url) !== '' ? trim($url) : null;
    }

    public function subjectKey(): ?string
    {
        $authType = session(PortalSession::KEY_AUTH_TYPE);
        if ($authType === 'line') {
            $lineId = session(PortalSession::KEY_LINE_USER_ID);
            if (is_string($lineId) && $lineId !== '') {
                return PortalPdpaConsent::TYPE_LINE.':'.$lineId;
            }
        }

        if ($authType === 'web') {
            $email = session(PortalSession::KEY_EMAIL);
            if (is_string($email) && $email !== '') {
                return PortalPdpaConsent::TYPE_WEB.':'.strtolower($email);
            }
        }

        return null;
    }

    public function hasConsent(): bool
    {
        if (! $this->isRequired()) {
            return true;
        }

        $subject = $this->subjectKey();
        if ($subject === null) {
            return false;
        }

        [$type, $key] = $this->parseSubject($subject);

        return PortalPdpaConsent::query()
            ->where('subject_type', $type)
            ->where('subject_key', $key)
            ->where('policy_version', $this->currentVersion())
            ->exists();
    }

    public function recordConsent(): void
    {
        $subject = $this->subjectKey();
        if ($subject === null) {
            return;
        }

        [$type, $key] = $this->parseSubject($subject);

        PortalPdpaConsent::query()->updateOrCreate(
            [
                'subject_type' => $type,
                'subject_key' => $key,
                'policy_version' => $this->currentVersion(),
            ],
            [
                'consented_at' => now(),
                'ip_address' => Request::ip(),
            ],
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseSubject(string $subject): array
    {
        $pos = strpos($subject, ':');
        if ($pos === false) {
            return ['', $subject];
        }

        return [substr($subject, 0, $pos), substr($subject, $pos + 1)];
    }
}
