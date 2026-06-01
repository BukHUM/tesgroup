<?php

namespace App\Http\Middleware;

use App\Services\Portal\PortalPresenceService;
use App\Support\PortalSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogPortalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (PortalSession::isAuthenticated()) {
            PortalPresenceService::touch($request);
            Log::channel('portal')->info('portal.access', [
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
                'auth_type' => session(PortalSession::KEY_AUTH_TYPE),
                'line_user_id' => session(PortalSession::KEY_LINE_USER_ID),
                'email' => session(PortalSession::KEY_EMAIL),
                'hospital_id' => PortalSession::hospitalId(),
                'status' => $response->getStatusCode(),
            ]);
        }

        return $response;
    }
}
