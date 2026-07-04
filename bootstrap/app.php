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
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
