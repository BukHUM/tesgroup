<?php

namespace Tests\Unit;

use App\Support\PortalLineMessages;
use App\Support\PortalUrl;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PortalLineMessagesTest extends TestCase
{
    #[Test]
    public function portal_login_hint_contains_login_url(): void
    {
        $message = PortalLineMessages::portalLoginHint();

        $this->assertStringContainsString(PortalUrl::login(), $message);
    }

    #[Test]
    public function transaction_deep_link_contains_portal_path(): void
    {
        $message = PortalLineMessages::transactionDeepLink('TX-0001', 42);

        $this->assertStringContainsString('TX-0001', $message);
        $this->assertStringContainsString('/portal/transactions/42', $message);
    }
}
