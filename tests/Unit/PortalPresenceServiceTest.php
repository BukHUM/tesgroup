<?php

namespace Tests\Unit;

use App\Services\Portal\PortalPresenceService;
use PHPUnit\Framework\TestCase;

class PortalPresenceServiceTest extends TestCase
{
    public function test_subject_key_for_line(): void
    {
        $this->assertSame('line:Uabc123', PortalPresenceService::subjectKey('line', 'Uabc123', ''));
    }

    public function test_subject_key_for_email(): void
    {
        $this->assertSame('email:test@hospital.com', PortalPresenceService::subjectKey('web', '', 'Test@Hospital.com'));
    }
}
