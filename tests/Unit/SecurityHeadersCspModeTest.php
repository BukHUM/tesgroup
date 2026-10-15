<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

final class SecurityHeadersCspModeTest extends TestCase
{
    public function test_report_only_mode_sets_report_only_header_when_forced_local(): void
    {
        config([
            'security.csp_mode' => 'report-only',
            'security.csp_force_local' => true,
        ]);

        $response = $this->runMiddleware();

        $this->assertTrue($response->headers->has('Content-Security-Policy-Report-Only'));
        $this->assertFalse($response->headers->has('Content-Security-Policy'));
    }

    public function test_enforce_mode_sets_enforcing_header_when_forced_local(): void
    {
        config([
            'security.csp_mode' => 'enforce',
            'security.csp_force_local' => true,
        ]);

        $response = $this->runMiddleware();

        $this->assertTrue($response->headers->has('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Content-Security-Policy-Report-Only'));
    }

    public function test_off_mode_skips_csp_header(): void
    {
        config([
            'security.csp_mode' => 'off',
            'security.csp_force_local' => true,
        ]);

        $response = $this->runMiddleware();

        $this->assertFalse($response->headers->has('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Content-Security-Policy-Report-Only'));
    }

    public function test_script_src_uses_nonce_without_unsafe_inline(): void
    {
        config([
            'security.csp_mode' => 'report-only',
            'security.csp_force_local' => true,
        ]);

        $policy = (string) $this->runMiddleware()->headers->get('Content-Security-Policy-Report-Only');

        $this->assertStringContainsString("script-src 'self' 'nonce-", $policy);
        $this->assertStringNotContainsString("'unsafe-inline'", explode('style-src', $policy)[0]);
        $this->assertStringContainsString("'unsafe-eval'", $policy);
    }

    private function runMiddleware(): Response
    {
        $middleware = new SecurityHeaders;
        $request = Request::create('/', 'GET');

        /** @var Response $response */
        $response = $middleware->handle($request, fn () => new Response('ok'));

        return $response;
    }
}
