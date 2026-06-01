<?php

namespace App\Http\Middleware;

use App\Services\Portal\PortalPresenceService;
use App\Support\PortalSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('portal.enabled', true)) {
            abort(503, 'พอร์ทัลลูกค้าปิดใช้งานชั่วคราว');
        }

        if (! PortalSession::isAuthenticated()) {
            return redirect()->route('portal.login');
        }

        PortalPresenceService::touch($request);

        return $next($request);
    }
}
