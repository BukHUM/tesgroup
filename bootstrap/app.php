<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require __DIR__.'/../routes/corporate.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sanctum middleware is handled automatically

        $middleware->alias([
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
            'performance.logging' => \App\Http\Middleware\PerformanceLogging::class,
            'database.logging' => \App\Http\Middleware\DatabaseQueryLogging::class,
            'web.permission' => \App\Http\Middleware\EnsureWebPermission::class,
            'web.permission.any' => \App\Http\Middleware\EnsureAnyWebPermission::class,
            'system.health.access' => \App\Http\Middleware\EnsureSystemHealthAccess::class,
            'portal.authenticated' => \App\Http\Middleware\EnsurePortalAuthenticated::class,
            'portal.pdpa' => \App\Http\Middleware\EnsurePortalPdpaConsented::class,
            'portal.hospital' => \App\Http\Middleware\EnsurePortalHospitalSelected::class,
            'portal.access.log' => \App\Http\Middleware\LogPortalAccess::class,
            'mobile.menu' => \App\Http\Middleware\EnsureMobileMenuAccess::class,
            'mobile.maintenance' => \App\Http\Middleware\EnsureMobileMaintenanceMode::class,
        ]);


        // Add performance monitoring middleware to web routes
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\PerformanceLogging::class,
            \App\Http\Middleware\DatabaseQueryLogging::class,
            \App\Http\Middleware\RecordHttpAudit::class,
            \App\Http\Middleware\DispatchFeedbackNotificationsAfterResponse::class,
            \App\Http\Middleware\FinishFastCgiRequest::class,
        ]);

        // Enable CORS for API routes
        $middleware->api(prepend: [
            \App\Http\Middleware\SimpleCorsMiddleware::class,
            \App\Http\Middleware\HandleApiAuthentication::class,
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        // ปิด FastCGI หลังส่ง JSON แล้ว — งาน afterResponse (เช่น LINE backlog)
        // รันต่อได้โดยไม่ให้มือถือรอจน timeout/502
        $middleware->api(append: [
            \App\Http\Middleware\FinishFastCgiRequest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // มือถือรายงาน 502 พร้อมข้อความ 405 ("GET ... resolve-backlog") ทั้งที่แอปยิง POST —
        // เก็บ header ของคำขอ 405 ฝั่ง api ไว้ดูว่าใคร/อะไร แปลง method ระหว่างทาง (proxy, redirect)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                \Illuminate\Support\Facades\Log::warning('[HTTP 405] method not allowed on api route', [
                    'method' => $request->method(),
                    'path' => $request->path(),
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'x_forwarded_for' => $request->header('x-forwarded-for'),
                    'via' => $request->header('via'),
                    'referer' => $request->header('referer'),
                    'has_authorization' => $request->hasHeader('authorization'),
                    'query' => $request->getQueryString(),
                ]);
            }

            return null; // ใช้ response 405 ปกติของ framework ต่อ
        });
    })->create();
