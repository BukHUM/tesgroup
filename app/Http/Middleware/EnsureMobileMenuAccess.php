<?php

namespace App\Http\Middleware;

use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileMenuGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks mobile module APIs when the user's role layout disables the menu.
 *
 * @see config('mobile.menu_api_patterns')
 */
class EnsureMobileMenuAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        $menuKey = $this->resolveMenuKey($request);
        if ($menuKey === null) {
            return $next($request);
        }

        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return $next($request);
        }

        if (app(MobileMenuGate::class)->allows($user, $menuKey)) {
            return $next($request);
        }

        return app(MobileMenuGate::class)->denyResponse($menuKey);
    }

    private function resolveMenuKey(Request $request): ?string
    {
        $patterns = (array) config('mobile.menu_api_patterns', []);

        foreach ($patterns as $menuKey => $pathPatterns) {
            if (! is_string($menuKey) || ! is_array($pathPatterns)) {
                continue;
            }
            foreach ($pathPatterns as $pattern) {
                if (is_string($pattern) && $request->is($pattern)) {
                    return $menuKey;
                }
            }
        }

        return null;
    }
}
