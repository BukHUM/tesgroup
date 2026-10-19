<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\MfaPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * After grace period, users under MFA enforce may only visit MFA setup + logout.
 */
final class EnsureMfaSetupComplete
{
    public function __construct(
        private readonly MfaPolicy $policy,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! $this->policy->mustCompleteSetup($user)) {
            return $next($request);
        }

        if ($request->routeIs('two-factor.*', 'logout', 'login')) {
            return $next($request);
        }

        return redirect()
            ->route('two-factor.show')
            ->with('error', 'ต้องเปิดยืนยันตัวตนสองขั้นตอนก่อนใช้ระบบ — หมดวันผ่อนผันแล้ว');
    }
}
