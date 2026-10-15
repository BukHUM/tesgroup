<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * OWASP A02 — security headers for web routes.
 * Register in bootstrap/app.php:  ->withMiddleware(fn ($m) => $m->web(append: [SecurityHeaders::class]))
 *
 * CSP uses a Vite nonce and no 'unsafe-eval', so use the Alpine CSP build (@alpinejs/csp)
 * and register logic with Alpine.data(). CSP is skipped locally so Vite HMR keeps working.
 *
 * Mode via config('security.csp_mode'): report-only | enforce | off
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        /** @var Response $response */
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        $cspHeader = $this->cspHeaderName();
        if ($cspHeader !== null) {
            $headers[$cspHeader] = $this->cspPolicy();
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value, replace: false);
        }

        return $response;
    }

    private function cspHeaderName(): ?string
    {
        if (app()->isLocal() && ! (bool) config('security.csp_force_local', false)) {
            return null;
        }

        return match (strtolower((string) config('security.csp_mode', 'report-only'))) {
            'enforce' => 'Content-Security-Policy',
            'off' => null,
            default => 'Content-Security-Policy-Report-Only',
        };
    }

    private function cspPolicy(): string
    {
        // Inline Blade scripts use <x-csp-script> (Vite nonce). Keep 'unsafe-eval'
        // until Alpine switches fully to the CSP build; styles still use 'unsafe-inline'.
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-".Vite::cspNonce()."' 'unsafe-eval'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: https:",
            "connect-src 'self' https: wss:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
