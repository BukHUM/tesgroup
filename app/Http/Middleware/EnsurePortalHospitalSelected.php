<?php

namespace App\Http\Middleware;

use App\Support\PortalRedirects;
use App\Support\PortalSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalHospitalSelected
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = PortalSession::allowedHospitalIds();

        if ($allowed === []) {
            return PortalRedirects::loginNoHospitalAccess();
        }

        if (count($allowed) > 1 && ! PortalSession::hospitalId()) {
            return redirect()->route('portal.hospitals.select');
        }

        if (count($allowed) === 1 && ! PortalSession::hospitalId()) {
            session([PortalSession::KEY_HOSPITAL_ID => $allowed[0]]);
        }

        if (! PortalSession::hospitalId()) {
            return redirect()->route('portal.hospitals.select');
        }

        return $next($request);
    }
}
