<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ปิดการเชื่อมต่อ FastCGI หลังส่ง response (terminate รันก่อน middleware อื่นในลำดับย้อน)
 * แจ้งเตือน feedback อยู่ใน DispatchFeedbackNotificationsAfterResponse ซึ่ง terminate หลัง middleware นี้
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

        // เรียกหลัง controller ทำงานเสร็จ — อย่าใช้ defer สำหรับงานสำคัญ (แจ้งเตือน feedback รัน sync ใน controller แล้ว)
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
    }
}
