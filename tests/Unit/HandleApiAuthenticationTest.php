<?php

namespace Tests\Unit;

use Tests\TestCase;

class HandleApiAuthenticationTest extends TestCase
{
    public function test_mobile_config_public_is_not_blocked_by_api_auth_middleware(): void
    {
        $response = $this->getJson('/api/mobile/config/public');

        $this->assertNotSame(401, $response->getStatusCode());
    }

    public function test_getdatetime_is_accessible_without_token(): void
    {
        $response = $this->getJson('/api/getdatetime');

        $response->assertOk();
    }

    public function test_auth_login_imei_is_accessible_without_token(): void
    {
        $response = $this->postJson('/api/auth/login-imei', [
            'device_id' => 'BE4B.251210.005',
            'device_platform' => 'android',
        ]);

        $this->assertNotSame(401, $response->getStatusCode());
        $response->assertJsonMissing(['message' => 'Unauthorized. Please login first.']);
    }

    public function test_protected_mobile_route_returns_401_without_token(): void
    {
        $response = $this->postJson('/api/mobiletransection/hos', []);

        $response->assertStatus(401);
    }
}
