<?php

namespace App\Http\Middleware;

use App\Services\Mobile\MobileAppVersionService;
use App\Services\Mobile\MobileRemoteConfigService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks authenticated mobile API usage while app maintenance mode is on.
 *
 * Whitelisted paths (config mobile.maintenance_exempt_api_patterns) stay available
 * so the client can read config and call logout.
 */
class EnsureMobileMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        $config = app(MobileRemoteConfigService::class);
        if (! $config->isMaintenanceMode()) {
            return $next($request);
        }

        foreach ((array) config('mobile.maintenance_exempt_api_patterns', []) as $pattern) {
            if (is_string($pattern) && $pattern !== '' && $request->is($pattern)) {
                return $next($request);
            }
        }

        return response()->json([
            'fnsuccess' => false,
            'code' => 'maintenance',
            'message' => $config->maintenanceMessage(),
            'appver' => app(MobileAppVersionService::class)->current(),
        ], 503);
    }
}
