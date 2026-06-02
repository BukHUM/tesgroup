<?php

namespace Tests\Unit;

use App\Models\FeedbackTicket;
use App\Services\AppSettingService;
use App\Services\ApplicationLogAlertReader;
use App\Services\FeedbackNotificationService;
use App\Services\FeedbackTicketActivityService;
use App\Services\LogAlertFingerprintNormalizer;
use App\Services\LogAutoFeedbackTicketService;
use Tests\TestCase;

class LogAutoFeedbackTicketServiceTest extends TestCase
{
    private function makeService(
        ?ApplicationLogAlertReader $logReader = null,
        ?FeedbackTicketActivityService $activityService = null,
        ?FeedbackNotificationService $notificationService = null,
        ?AppSettingService $appSettings = null,
    ): LogAutoFeedbackTicketService {
        return new LogAutoFeedbackTicketService(
            $logReader ?? new ApplicationLogAlertReader,
            $activityService ?? $this->createMock(FeedbackTicketActivityService::class),
            $notificationService ?? $this->createMock(FeedbackNotificationService::class),
            $appSettings ?? $this->createMock(AppSettingService::class),
            new LogAlertFingerprintNormalizer,
        );
    }

    public function test_levels_at_or_above_error_excludes_warning(): void
    {
        $service = $this->makeService();

        $levels = $service->levelsAtOrAbove('error');

        $this->assertContains('error', $levels);
        $this->assertContains('critical', $levels);
        $this->assertNotContains('warning', $levels);
    }

    public function test_fingerprint_is_stable_for_same_normalized_alert(): void
    {
        $service = $this->makeService();

        $alert = [
            'level' => 'error',
            'file' => 'laravel.log',
            'summary' => 'file_put_contents(/var/www/storage/framework/cache/data/aaa): Permission denied',
        ];

        $this->assertSame($service->fingerprint($alert), $service->fingerprint($alert));
    }

    public function test_similar_file_put_contents_errors_share_fingerprint(): void
    {
        $service = $this->makeService();

        $alertA = [
            'level' => 'error',
            'file' => 'laravel.log',
            'summary' => 'file_put_contents(/var/www/storage/framework/cache/data/aaa): Permission denied',
        ];
        $alertB = [
            'level' => 'error',
            'file' => 'laravel-2026-05-24.log',
            'summary' => 'file_put_contents(/var/www/storage/framework/views/bbb.php): Permission denied',
        ];

        $this->assertSame($service->fingerprint($alertA), $service->fingerprint($alertB));
    }

    public function test_auto_from_log_ticket_uses_system_reporter_label(): void
    {
        $ticket = new FeedbackTicket([
            'admin_note' => FeedbackTicket::ADMIN_NOTE_AUTO_LOG,
        ]);

        $this->assertTrue($ticket->isAutoFromLog());
        $this->assertSame('ระบบ (อัตโนมัติจาก log)', $ticket->reporterLabel());
    }

    public function test_min_occurrences_reads_from_app_settings(): void
    {
        $appSettings = $this->createMock(AppSettingService::class);
        $appSettings->method('getInt')
            ->with('log_auto_feedback_min_occurrences', 0)
            ->willReturn(3);

        $service = $this->makeService(appSettings: $appSettings);

        $this->assertSame(3, $service->minOccurrences());
    }

    public function test_should_skip_scheduler_meta_errors(): void
    {
        $service = $this->makeService();

        $this->assertTrue($service->shouldSkipAlert([
            'summary' => "Scheduled command ['/www/server/php/84/bin/php' 'artisan' logs:auto-feedback-tickets] failed with exit code [255].",
        ]));

        $this->assertTrue($service->shouldSkipAlert([
            'summary' => 'SQLSTATE[23000]: Integrity constraint violation',
        ]) === false);
    }
}
