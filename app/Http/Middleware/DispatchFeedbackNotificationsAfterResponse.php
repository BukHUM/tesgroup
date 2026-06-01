<?php

namespace App\Http\Middleware;

use App\Support\FeedbackPendingNotifications;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * รันแจ้งเตือน feedback หลัง response — ลงทะเบียนใน terminate ก่อน FinishFastCgiRequest
 * (terminate ย้อนลำดับ → หลัง fastcgi_finish_request client ได้รับผลแล้ว)
 */
class DispatchFeedbackNotificationsAfterResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($response->getStatusCode() >= 400) {
            FeedbackPendingNotifications::flushIfNeeded();

            return;
        }

        FeedbackPendingNotifications::flush();
    }
}
