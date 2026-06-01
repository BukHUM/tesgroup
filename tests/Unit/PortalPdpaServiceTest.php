<?php

namespace Tests\Unit;

use App\Services\Portal\PortalPdpaService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PortalPdpaServiceTest extends TestCase
{
    #[Test]
    public function is_not_required_when_disabled_in_config(): void
    {
        config(['portal.pdpa.enabled' => false]);

        $service = new PortalPdpaService;

        $this->assertTrue($service->hasConsent());
    }

    #[Test]
    public function current_version_comes_from_config(): void
    {
        config(['portal.pdpa.version' => 'test-v1']);

        $service = new PortalPdpaService;

        $this->assertSame('test-v1', $service->currentVersion());
    }
}
