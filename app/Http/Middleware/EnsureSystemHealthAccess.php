<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSystemHealthAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        if ($user->hasWebPermission('system_health') || $user->hasWebPermission('settings')) {
            return $next($request);
        }

        abort(403);
    }
}
