<?php

namespace Tests\Unit;

use App\Models\MobileDeviceRegistrationRequest;
use App\Services\Mobile\MobileDeviceRegistrationRequestService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileDeviceRegistrationRequestServiceTest extends TestCase
{
    public function test_submit_rejects_unknown_user_code(): void
    {
        if (! Schema::hasTable('tb_mobile_device_registration_requests')) {
            $this->markTestSkipped('tb_mobile_device_registration_requests not available');
        }

        $result = app(MobileDeviceRegistrationRequestService::class)
            ->submit('__NO_SUCH_USER_CODE__', 'ABCD1234EFGH5678');

        $this->assertFalse($result['fnsuccess']);
        $this->assertStringContainsString('ไม่พบรหัสพนักงาน', $result['message']);
    }

    public function test_submit_creates_pending_request_for_existing_user(): void
    {
        if (! Schema::hasTable('tb_mobile_device_registration_requests') || ! Schema::hasTable('tb_user')) {
            $this->markTestSkipped('registration tables not available');
        }

        $user = DB::table('tb_user')->where('inactive', 0)->whereNotNull('user_code')->first();
        if ($user === null) {
            $this->markTestSkipped('no active user with user_code');
        }

        $deviceId = 'TST'.strtoupper(substr(md5((string) microtime(true)), 0, 12));
        $service = app(MobileDeviceRegistrationRequestService::class);
        $result = $service->submit((string) $user->user_code, $deviceId, 'android', 'unit test');

        $this->assertTrue($result['fnsuccess']);

        $row = MobileDeviceRegistrationRequest::query()
            ->where('user_id', (int) $user->id)
            ->where('device_id', $deviceId)
            ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
            ->first();

        $this->assertNotNull($row);

        $row->update([
            'status' => MobileDeviceRegistrationRequest::STATUS_SUPERSEDED,
            'processed_at' => now(),
        ]);
    }
}
