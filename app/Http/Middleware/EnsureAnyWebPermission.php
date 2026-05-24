<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAnyWebPermission
{
    /**
     * อนุญาตเมื่อมีสิทธิ์อย่างน้อยหนึ่งคีย์ (คั่นด้วย comma)
     *
     * @param  string  $permissions  เช่น audit_log,settings
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        foreach (explode(',', $permissions) as $permission) {
            $permission = trim($permission);
            if ($permission !== '' && $user->hasWebPermission($permission)) {
                return $next($request);
            }
        }

        abort(403);
    }
}
