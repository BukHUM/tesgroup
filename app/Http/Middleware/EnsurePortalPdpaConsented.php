<?php

namespace App\Http\Middleware;

use App\Services\Portal\PortalPdpaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalPdpaConsented
{
    public function __construct(
        private readonly PortalPdpaService $pdpa,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->pdpa->isRequired() || $this->pdpa->hasConsent()) {
            return $next($request);
        }

        return redirect()->route('portal.pdpa.consent');
    }
}
