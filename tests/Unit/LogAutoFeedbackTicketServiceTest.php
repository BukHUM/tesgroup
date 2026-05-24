<?php

namespace Tests\Unit;

use App\Models\FeedbackTicket;
use App\Services\ApplicationLogAlertReader;
use App\Services\FeedbackNotificationService;
use App\Services\FeedbackTicketActivityService;
use App\Services\LogAutoFeedbackTicketService;
use App\Services\AppSettingService;
use Tests\TestCase;

class LogAutoFeedbackTicketServiceTest extends TestCase
{
    public function test_levels_at_or_above_error_excludes_warning(): void
    {
        $service = new LogAutoFeedbackTicketService(
            new ApplicationLogAlertReader,
            $this->createMock(FeedbackTicketActivityService::class),
            $this->createMock(FeedbackNotificationService::class),
            $this->createMock(AppSettingService::class),
        );

        $levels = $service->levelsAtOrAbove('error');

        $this->assertContains('error', $levels);
        $this->assertContains('critical', $levels);
        $this->assertNotContains('warning', $levels);
    }

    public function test_fingerprint_is_stable_for_same_alert(): void
    {
        $service = new LogAutoFeedbackTicketService(
            new ApplicationLogAlertReader,
            $this->createMock(FeedbackTicketActivityService::class),
            $this->createMock(FeedbackNotificationService::class),
            $this->createMock(AppSettingService::class),
        );

        $alert = [
            'level' => 'error',
            'file' => 'laravel.log',
            'summary' => 'Something failed',
        ];

        $this->assertSame($service->fingerprint($alert), $service->fingerprint($alert));
    }

    public function test_auto_from_log_ticket_uses_system_reporter_label(): void
    {
        $ticket = new FeedbackTicket([
            'admin_note' => FeedbackTicket::ADMIN_NOTE_AUTO_LOG,
        ]);

        $this->assertTrue($ticket->isAutoFromLog());
        $this->assertSame('ระบบ (อัตโนมัติจาก log)', $ticket->reporterLabel());
    }
}
