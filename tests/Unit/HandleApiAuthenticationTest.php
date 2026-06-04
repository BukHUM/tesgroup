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

    public function test_protected_mobile_route_returns_401_without_token(): void
    {
        $response = $this->postJson('/api/mobiletransection/hos', []);

        $response->assertStatus(401);
    }
}
