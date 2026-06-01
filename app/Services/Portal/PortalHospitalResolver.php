<?php

namespace App\Services\Portal;

use App\Models\Hospital;
use App\Models\HospitalLineRecipient;
use App\Models\HospitalPortalAccess;
use Illuminate\Support\Collection;

/**
 * รวมสิทธิ์โรงพยาบาลจาก LINE recipient + portal access (D1, D6)
 */
class PortalHospitalResolver
{
    /**
     * @return Collection<int, Hospital>
     */
    public function hospitalsForLineUser(string $lineUserId): Collection
    {
        $recipientIds = HospitalLineRecipient::query()
            ->active()
            ->where('line_user_id', $lineUserId)
            ->pluck('hospital_id');

        $portalLineIds = HospitalPortalAccess::query()
            ->active()
            ->where('auth_type', HospitalPortalAccess::AUTH_LINE)
            ->where('line_user_id', $lineUserId)
            ->pluck('hospital_id');

        $ids = $recipientIds->merge($portalLineIds)->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Hospital::query()
            ->whereIn('id', $ids)
            ->orderBy('hospital_name')
            ->get();
    }

    /**
     * @return Collection<int, Hospital>
     */
    public function hospitalsForWebEmail(string $email): Collection
    {
        $ids = HospitalPortalAccess::query()
            ->active()
            ->where('auth_type', HospitalPortalAccess::AUTH_WEB)
            ->where('email', $email)
            ->pluck('hospital_id')
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Hospital::query()
            ->whereIn('id', $ids)
            ->orderBy('hospital_name')
            ->get();
    }

    public function verifyWebCredentials(string $email, string $password): bool
    {
        $row = HospitalPortalAccess::query()
            ->active()
            ->where('auth_type', HospitalPortalAccess::AUTH_WEB)
            ->where('email', $email)
            ->whereNotNull('password')
            ->first();

        if (! $row || ! $row->password) {
            return false;
        }

        return password_verify($password, $row->password);
    }

    public function touchWebLogin(string $email): void
    {
        HospitalPortalAccess::query()
            ->active()
            ->where('auth_type', HospitalPortalAccess::AUTH_WEB)
            ->where('email', $email)
            ->update(['last_login_at' => now()]);
    }
}
