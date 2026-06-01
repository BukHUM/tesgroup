<?php

namespace App\Services\Portal;

use App\Models\HospitalPortalAccess;
use App\Support\PortalSession;
use Illuminate\Support\Collection;

class PortalAuthService
{
    public function __construct(
        private readonly PortalHospitalResolver $hospitals,
        private readonly LineLoginService $lineLogin,
        private readonly PortalHospitalRememberService $remember,
    ) {}

    /**
     * @param  array{line_user_id: string, display_name?: ?string}  $profile
     */
    public function loginLine(array $profile): bool
    {
        $lineUserId = trim((string) ($profile['line_user_id'] ?? ''));
        if ($lineUserId === '') {
            return false;
        }

        $list = $this->hospitals->hospitalsForLineUser($lineUserId);
        if ($list->isEmpty()) {
            return false;
        }

        $this->establishSession('line', $list, [
            'line_user_id' => $lineUserId,
            'display_name' => $profile['display_name'] ?? null,
        ]);

        return true;
    }

    public function loginWeb(string $email, string $password): bool
    {
        $email = strtolower(trim($email));
        if ($email === '' || ! $this->hospitals->verifyWebCredentials($email, $password)) {
            return false;
        }

        $list = $this->hospitals->hospitalsForWebEmail($email);
        if ($list->isEmpty()) {
            return false;
        }

        $displayName = HospitalPortalAccess::query()
            ->active()
            ->where('auth_type', HospitalPortalAccess::AUTH_WEB)
            ->where('email', $email)
            ->value('display_name');

        $this->establishSession('web', $list, [
            'email' => $email,
            'display_name' => $displayName,
        ]);

        $this->hospitals->touchWebLogin($email);

        return true;
    }

    /**
     * @param  Collection<int, \App\Models\Hospital>  $hospitals
     * @param  array<string, mixed>  $meta
     */
    private function establishSession(string $authType, Collection $hospitals, array $meta): void
    {
        PortalSession::flush();

        session([
            PortalSession::KEY_AUTHENTICATED => true,
            PortalSession::KEY_AUTH_TYPE => $authType,
            PortalSession::KEY_HOSPITAL_IDS => $hospitals->pluck('id')->all(),
            PortalSession::KEY_DISPLAY_NAME => $meta['display_name'] ?? null,
            PortalSession::KEY_LINE_USER_ID => $meta['line_user_id'] ?? null,
            PortalSession::KEY_EMAIL => $meta['email'] ?? null,
        ]);

        if ($hospitals->count() === 1) {
            $this->selectHospital((int) $hospitals->first()->id);

            return;
        }

        $remembered = $this->remember->rememberedHospitalId($hospitals->pluck('id')->all());
        if ($remembered !== null) {
            session([PortalSession::KEY_HOSPITAL_ID => $remembered]);
        }

        if (request()) {
            PortalPresenceService::registerLogin(request());
        }
    }

    public function selectHospital(int $hospitalId): void
    {
        PortalSession::assertHospitalAllowed($hospitalId);
        session([PortalSession::KEY_HOSPITAL_ID => $hospitalId]);
        $this->remember->remember($hospitalId);

        if (request()) {
            PortalPresenceService::touch(request());
        }
    }

    public function applyRememberedHospital(): bool
    {
        $ids = PortalSession::allowedHospitalIds();
        if (count($ids) <= 1 || PortalSession::hospitalId()) {
            return PortalSession::hospitalId() !== null;
        }

        $remembered = $this->remember->rememberedHospitalId($ids);
        if ($remembered === null) {
            return false;
        }

        session([PortalSession::KEY_HOSPITAL_ID => $remembered]);

        return true;
    }

    public function logout(): void
    {
        PortalPresenceService::removeCurrentSession();
        PortalSession::flush();
        $this->remember->clearCookie();
    }

    public function lineLogin(): LineLoginService
    {
        return $this->lineLogin;
    }
}
