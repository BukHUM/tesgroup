<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebPermission
{
    /**
     * @param  string  $permission  คีย์จาก config/web_permissions.php
     * @param  string|null  $ownableRouteKey  ชื่อพารามิเตอร์ route (เช่น user) — ถ้าเป็นโมเดลเดียวกับผู้ล็อกอิน อนุญาตโดยไม่ต้องมีสิทธิ์โมดูล (เช่น ดูโปรไฟล์ตนเอง)
     */
    public function handle(Request $request, Closure $next, string $permission, ?string $ownableRouteKey = null): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        if ($user->hasWebPermission($permission)) {
            return $next($request);
        }

        if ($ownableRouteKey !== null && $ownableRouteKey !== '') {
            $model = $request->route($ownableRouteKey);
            if ($model instanceof Model && (int) $model->getKey() === (int) $user->getKey()) {
                return $next($request);
            }
        }

        abort(403);
    }
}
