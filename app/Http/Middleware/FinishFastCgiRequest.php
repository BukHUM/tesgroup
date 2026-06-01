<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ปิดการเชื่อมต่อ FastCGI กับ nginx หลังส่ง response แล้ว
 * เพื่อไม่ให้ terminate (defer, audit, SMTP) ทำให้ upstream timeout → 502
 */
class FinishFastCgiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($response->getStatusCode() >= 400) {
            return;
        }

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
    }
}
