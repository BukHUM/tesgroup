<?php

namespace Tests\Unit;

use App\Models\Notification;
use App\Services\Mobile\MobileDeviceRegistrationNotificationService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileDeviceRegistrationNotificationServiceTest extends TestCase
{
    public function test_notify_new_request_creates_web_notification_for_users_permission_holder(): void
    {
        if (! Schema::hasTable('tb_notifications') || ! Schema::hasTable('tb_user')) {
            $this->markTestSkipped('notification tables not available');
        }

        $admin = \App\Models\User::query()
            ->where('inactive', 0)
            ->get()
            ->first(fn (\App\Models\User $user) => $user->hasWebPermission('users'));

        if ($admin === null) {
            $this->markTestSkipped('no user with users permission');
        }

        $before = Notification::query()
            ->where('user_id', $admin->id)
            ->where('type', 'mobile_device_registration_request')
            ->count();

        $request = new \App\Models\MobileDeviceRegistrationRequest([
            'id' => 999001,
            'user_id' => $admin->id,
            'user_code' => 'TEST001',
            'device_id' => 'ABCD1234EFGH5678',
            'device_platform' => 'android',
            'status' => \App\Models\MobileDeviceRegistrationRequest::STATUS_PENDING,
        ]);
        $request->setRelation('user', $admin);

        app(MobileDeviceRegistrationNotificationService::class)->notifyNewRequest($request);

        $after = Notification::query()
            ->where('user_id', $admin->id)
            ->where('type', 'mobile_device_registration_request')
            ->count();

        $this->assertGreaterThan($before, $after);
    }
}
