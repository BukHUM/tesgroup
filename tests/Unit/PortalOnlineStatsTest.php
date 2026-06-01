<?php

namespace Tests\Unit;

use App\Support\PortalOnlineStats;
use App\Support\PortalSession;
use PHPUnit\Framework\TestCase;

class PortalOnlineStatsTest extends TestCase
{
    public function test_reads_serialized_portal_session_payload(): void
    {
        $inner = serialize([
            PortalSession::KEY_AUTHENTICATED => true,
            PortalSession::KEY_AUTH_TYPE => 'line',
            PortalSession::KEY_LINE_USER_ID => 'U123abc',
            PortalSession::KEY_DISPLAY_NAME => 'ทดสอบ',
            PortalSession::KEY_HOSPITAL_ID => 5,
        ]);
        $payload = base64_encode($inner);

        $method = new \ReflectionMethod(PortalOnlineStats::class, 'readSessionPayload');
        $method->setAccessible(true);
        $data = $method->invoke(null, $payload);

        $this->assertTrue($data[PortalSession::KEY_AUTHENTICATED]);
        $this->assertSame('line', $data[PortalSession::KEY_AUTH_TYPE]);
        $this->assertSame('U123abc', $data[PortalSession::KEY_LINE_USER_ID]);
    }

    public function test_subject_key_prefers_line(): void
    {
        $method = new \ReflectionMethod(PortalOnlineStats::class, 'subjectKey');
        $method->setAccessible(true);

        $this->assertSame('line:U1', $method->invoke(null, 'line', 'U1', 'a@b.com'));
        $this->assertSame('email:a@b.com', $method->invoke(null, 'email', '', 'A@B.com'));
    }
}
