<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HandleApiAuthentication
{
    /**
     * Paths under `api/*` that do not require Sanctum (must match routes/api.php).
     *
     * @var list<string>
     */
    private const PUBLIC_PATH_PATTERNS = [
        'api/user-avatar/*',
        'api/auth/login',
        'api/auth/login-imei',
        'api/auth/device-registration-request',
        'api/auth/device-registration-status',
        'api/mobile/config/public',
        'api/getdatetime',
        'api/line/webhook',
        'api/public/survey/*',
        'api/public/corporate-stats/*',
        'api/transactions',
        'api/transactions/test',
        'api/test-user/*',
        'api/test-password',
    ];

    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('api/*') && ! $this->isPublicApiPath($request) && ! Auth::guard('sanctum')->check()) {
            return response()->json([
                'fnsuccess' => false,
                'message' => 'Unauthorized. Please login first.',
                'data' => [],
                'redirect_to_login' => true,
            ], 401)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
                ->header('Access-Control-Allow-Credentials', 'true')
                ->header('Access-Control-Max-Age', '86400');
        }

        return $next($request);
    }

    private function isPublicApiPath(Request $request): bool
    {
        $path = trim($request->path(), '/');
        if (str_starts_with($path, 'api/user-avatar/')) {
            return true;
        }

        foreach (self::PUBLIC_PATH_PATTERNS as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }
}
