<?php

namespace Tests\Unit;

use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Support\AuditLogRecorder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuditLogRecorderExclusionTest extends TestCase
{
    #[Test]
    public function feedback_ticket_activity_is_not_audited(): void
    {
        $this->assertFalse(AuditLogRecorder::shouldRecord(new FeedbackTicketActivity));
        $this->assertTrue(AuditLogRecorder::shouldRecord(new FeedbackTicket));
    }
}
