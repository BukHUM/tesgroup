<?php

namespace Tests\Unit;

use App\Services\Portal\LineLoginService;
use Tests\TestCase;

class PortalHospitalResolverTest extends TestCase
{
    public function test_line_login_generates_state_token(): void
    {
        $state = app(LineLoginService::class)->generateState();

        $this->assertSame(40, strlen($state));
    }

    public function test_portal_config_has_login_urls(): void
    {
        $this->assertStringContainsString('line.me', config('portal.line_login.authorize_url'));
    }
}
