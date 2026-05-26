<?php

namespace Tests\Unit;

use App\Models\FeedbackTicket;
use App\Models\User;
use Tests\TestCase;

class FeedbackTicketReporterLabelTest extends TestCase
{
    public function test_auto_log_ticket_uses_system_reporter_label_not_linked_user(): void
    {
        $user = new User([
            'id' => 99,
            'uname' => 'songkran',
            'full_name' => 'นายสงกรานต์ เวรวรณ์',
        ]);
        $ticket = new FeedbackTicket([
            'user_id' => $user->id,
            'admin_note' => FeedbackTicket::ADMIN_NOTE_AUTO_LOG,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => '[Log ERROR] example',
        ]);
        $ticket->setRelation('user', $user);

        $label = $ticket->reporterLabel();

        $this->assertTrue($ticket->isAutoFromLog());
        $this->assertStringNotContainsString('สงกรานต์', $label);
        $this->assertStringContainsString('ระบบ', $label);
        $this->assertStringContainsString('log', strtolower($label));
    }

    public function test_legacy_auto_log_ticket_without_admin_note_uses_system_label(): void
    {
        $user = new User([
            'id' => 99,
            'uname' => 'songkran',
            'full_name' => 'นายสงกรานต์ เวรวรณ์',
        ]);
        $ticket = new FeedbackTicket([
            'user_id' => $user->id,
            'admin_note' => null,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => '[Log ERROR] file_put_contents(...): Failed to open stream',
            'body' => FeedbackTicket::BODY_MARKER_AUTO_LOG."\n\nระดับ: ERROR",
        ]);
        $ticket->setRelation('user', $user);

        $this->assertTrue($ticket->isAutoFromLog());
        $this->assertStringContainsString('ระบบ', $ticket->reporterLabel());
        $this->assertStringNotContainsString('สงกรานต์', $ticket->reporterLabel());
    }

    public function test_auto_customer_satisfaction_ticket_uses_system_reporter_label(): void
    {
        $user = new User([
            'id' => 28,
            'uname' => 'songkran',
            'full_name' => 'นายสงกรานต์ เวรวรรณ์',
        ]);
        $ticket = new FeedbackTicket([
            'user_id' => $user->id,
            'admin_note' => FeedbackTicket::ADMIN_NOTE_AUTO_CSAT.':tx=75887451',
            'type' => FeedbackTicket::TYPE_CUSTOMER_SATISFACTION,
            'subject' => '[ประเมินลูกค้า 2/5] ตัวอย่าง',
            'body' => FeedbackTicket::BODY_MARKER_AUTO_CSAT."\n\nรหัสงาน: TN-1",
        ]);
        $ticket->setRelation('user', $user);

        $this->assertTrue($ticket->isAutoFromCustomerSatisfaction());
        $this->assertTrue($ticket->isSystemAutoReporter());
        $this->assertStringContainsString('ระบบ', $ticket->reporterLabel());
        $this->assertStringContainsString('แบบประเมิน', $ticket->reporterLabel());
        $this->assertStringNotContainsString('สงกรานต์', $ticket->reporterLabel());
    }

    public function test_manual_ticket_uses_reporter_user_name(): void
    {
        $user = new User([
            'id' => 1,
            'uname' => 'paitoon',
            'full_name' => 'PAITOON PAIROR',
        ]);
        $ticket = new FeedbackTicket([
            'user_id' => $user->id,
            'admin_note' => null,
        ]);
        $ticket->setRelation('user', $user);

        $this->assertSame('PAITOON PAIROR', $ticket->reporterLabel());
    }
}
