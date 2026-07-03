<?php

namespace App\Services\Mobile;

use App\Models\MobileDeviceRegistrationRequest;
use App\Services\NotificationDispatcherService;
use App\Support\MobileDeviceId;

class MobileDeviceRegistrationNotificationService
{
    public function notifyNewRequest(MobileDeviceRegistrationRequest $request): void
    {
        $request->loadMissing('user:id,full_name,user_code,uname');

        $employeeLabel = trim((string) ($request->user?->full_name ?? ''));
        if ($employeeLabel === '') {
            $employeeLabel = (string) $request->user_code;
        }

        $deviceLabel = MobileDeviceId::mask($request->device_id) ?? $request->device_id;

        $title = 'คำขอลงทะเบียนเครื่องใหม่';
        $message = "{$employeeLabel} ({$request->user_code}) ขอลงทะเบียนเครื่อง {$deviceLabel}";

        $data = [
            'device_registration_request_id' => $request->id,
            'user_id' => $request->user_id,
            'user_code' => $request->user_code,
            'device_id' => $request->device_id,
            'url' => route('users.device-registration-requests', ['highlight' => $request->id]),
        ];

        app(NotificationDispatcherService::class)->dispatch(
            'mobile_device_registration_request',
            $title,
            $message,
            $data,
        );
    }
}
