<?php

namespace Tests\Unit;

use App\Support\PortalMessages;
use PHPUnit\Framework\TestCase;

class PortalMessagesTest extends TestCase
{
    public function test_no_hospital_access_mentions_contact(): void
    {
        $msg = PortalMessages::noHospitalAccess();

        $this->assertStringContainsString('ยังไม่ได้ผูก', $msg);
        $this->assertStringContainsString('ติดต่อเจ้าหน้าที่ TES', $msg);
    }

    public function test_oauth_session_interrupted_mentions_retry_and_contact(): void
    {
        $msg = PortalMessages::oauthSessionInterrupted();

        $this->assertStringContainsString('อีกครั้ง', $msg);
        $this->assertStringContainsString('ติดต่อเจ้าหน้าที่ TES', $msg);
    }
}
