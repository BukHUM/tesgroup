<?php

use App\Http\Middleware\DatabaseQueryLogging;
use App\Http\Middleware\DispatchFeedbackNotificationsAfterResponse;
use App\Http\Middleware\EnsureAnyWebPermission;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureMfaSetupComplete;
use App\Http\Middleware\EnsureMobileMaintenanceMode;
use App\Http\Middleware\EnsureMobileMenuAccess;
use App\Http\Middleware\EnsurePortalAuthenticated;
use App\Http\Middleware\EnsurePortalHospitalSelected;
use App\Http\Middleware\EnsurePortalPdpaConsented;
use App\Http\Middleware\EnsureSystemHealthAccess;
use App\Http\Middleware\EnsureWebPermission;
use App\Http\Middleware\FinishFastCgiRequest;
use App\Http\Middleware\HandleApiAuthentication;
use App\Http\Middleware\LogPortalAccess;
use App\Http\Middleware\PerformanceLogging;
use App\Http\Middleware\RecordHttpAudit;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SimpleCorsMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sanctum middleware is handled automatically

        $middleware->alias([
            'verified' => EnsureEmailIsVerified::class,
            'performance.logging' => PerformanceLogging::class,
            'database.logging' => DatabaseQueryLogging::class,
            'web.permission' => EnsureWebPermission::class,
            'web.permission.any' => EnsureAnyWebPermission::class,
            'system.health.access' => EnsureSystemHealthAccess::class,
            'portal.authenticated' => EnsurePortalAuthenticated::class,
            'portal.pdpa' => EnsurePortalPdpaConsented::class,
            'portal.hospital' => EnsurePortalHospitalSelected::class,
            'portal.access.log' => LogPortalAccess::class,
            'mobile.menu' => EnsureMobileMenuAccess::class,
            'mobile.maintenance' => EnsureMobileMaintenanceMode::class,
            'mfa.setup' => EnsureMfaSetupComplete::class,
        ]);

        // Add performance monitoring middleware to web routes
        $middleware->web(append: [
            SecurityHeaders::class,
            PerformanceLogging::class,
            DatabaseQueryLogging::class,
            RecordHttpAudit::class,
            EnsureMfaSetupComplete::class,
            DispatchFeedbackNotificationsAfterResponse::class,
            FinishFastCgiRequest::class,
        ]);

        // Enable CORS for API routes
        $middleware->api(prepend: [
            SimpleCorsMiddleware::class,
            HandleApiAuthentication::class,
            EnsureFrontendRequestsAreStateful::class,
        ]);

        // ปิด FastCGI หลังส่ง JSON แล้ว — งาน afterResponse (เช่น LINE backlog)
        // รันต่อได้โดยไม่ให้มือถือรอจน timeout/502
        $middleware->api(append: [
            FinishFastCgiRequest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // มือถือรายงาน 502 พร้อมข้อความ 405 ("GET ... resolve-backlog") ทั้งที่แอปยิง POST —
        // เก็บ header ของคำขอ 405 ฝั่ง api ไว้ดูว่าใคร/อะไร แปลง method ระหว่างทาง (proxy, redirect)
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                Log::warning('[HTTP 405] method not allowed on api route', [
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
