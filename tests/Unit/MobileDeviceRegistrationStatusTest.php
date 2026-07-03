<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileDeviceRegistrationRequestService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileDeviceRegistrationStatusTest extends TestCase
{
    public function test_resolve_device_status_returns_unregistered_for_unknown_device(): void
    {
        if (! Schema::hasTable('tb_user')) {
            $this->markTestSkipped('tb_user not available');
        }

        $result = app(MobileDeviceRegistrationRequestService::class)
            ->resolveDeviceStatus('ZZZZNOTREGISTERED9999');

        $this->assertSame('unregistered', $result['status']);
    }

    public function test_resolve_device_status_returns_unknown_for_invalid_device_id(): void
    {
        $result = app(MobileDeviceRegistrationRequestService::class)
            ->resolveDeviceStatus('');

        $this->assertSame('unknown', $result['status']);
    }
}
