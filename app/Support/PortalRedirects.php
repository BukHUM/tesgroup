<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;

final class PortalRedirects
{
    public static function loginNoHospitalAccess(): RedirectResponse
    {
        return redirect()
            ->route('portal.login')
            ->with('warning', PortalMessages::noHospitalAccess());
    }
}
