<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HandleApiAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if this is an API request
        if ($request->is('api/*')) {
            // Skip authentication for public endpoints
            $publicEndpoints = [
                'api/auth/login',
                'api/test-user/*',
                'api/test-password',
                'api/transactions',
                'api/transactions/test',
                'api/mobiletransaction/hos',
                'api/mobiletransaction/hos/test',
                'api/line/webhook',
                'api/public/survey/*',
            ];
            
            $isPublicEndpoint = false;
            $requestPath = $request->path();
            
            // Debug logging
            \Log::info('API Request Path: ' . $requestPath);
            
            foreach ($publicEndpoints as $endpoint) {
                if ($request->is($endpoint)) {
                    $isPublicEndpoint = true;
                    \Log::info('Public endpoint matched: ' . $endpoint);
                    break;
                }
            }
            
            // If not authenticated and not a public endpoint, return JSON response instead of redirect
            if (!$isPublicEndpoint && !Auth::guard('sanctum')->check()) {
                return response()->json([
                    'fnsuccess' => false,
                    'message' => 'Unauthorized. Please login first.',
                    'data' => [],
                    'redirect_to_login' => true
                ], 401)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
                ->header('Access-Control-Allow-Credentials', 'true')
                ->header('Access-Control-Max-Age', '86400');
            }
        }

        return $next($request);
    }
}
