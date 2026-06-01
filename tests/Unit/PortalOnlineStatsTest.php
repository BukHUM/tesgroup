<?php

namespace Tests\Unit;

use App\Services\Portal\PortalPresenceService;
use PHPUnit\Framework\TestCase;

class PortalOnlineStatsTest extends TestCase
{
    public function test_subject_key_delegates_to_presence_service(): void
    {
        $this->assertSame('line:U1', PortalPresenceService::subjectKey('line', 'U1', ''));
    }
}
