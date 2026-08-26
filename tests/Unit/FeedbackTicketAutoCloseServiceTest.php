<?php

namespace Tests\Unit;

use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Services\FeedbackNotificationService;
use App\Services\FeedbackTicketActivityService;
use App\Services\FeedbackTicketAutoCloseService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FeedbackTicketAutoCloseServiceTest extends TestCase
{
    private FeedbackTicketAutoCloseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        SchemaCache::reset();

        config([
            'feedback.auto_close.enabled' => true,
            'feedback.auto_close.resolved_hours' => 24,
        ]);

        $notifications = $this->createMock(FeedbackNotificationService::class);
        $notifications->method('autoClosedBySystem');

        $this->service = new FeedbackTicketAutoCloseService(
            new FeedbackTicketActivityService,
            $notifications,
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_resolved_at_reads_meta_from_loaded_activities_without_json_path_sql(): void
    {
        Carbon::setTestNow(now()->subHours(48));

        $ticket = FeedbackTicket::query()->create([
            'user_id' => 1,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => 'resolved ticket',
            'body' => 'body',
            'status' => FeedbackTicket::STATUS_RESOLVED,
        ]);

        FeedbackTicketActivity::query()->create([
            'feedback_ticket_id' => $ticket->id,
            'user_id' => 2,
            'type' => FeedbackTicketActivity::TYPE_STATUS_CHANGED,
            'meta' => ['from' => 'pending', 'to' => 'resolved'],
        ]);

        Carbon::setTestNow();
        $ticket->load('activities');
        $resolvedAt = $this->service->resolvedAt($ticket);

        $this->assertNotNull($resolvedAt);
        $this->assertTrue($this->service->isEligibleForAutoClose($ticket, now()));
    }

    public function test_close_eligible_tickets_closes_stale_resolved_cases(): void
    {
        Carbon::setTestNow(now()->subHours(48));

        $ticket = FeedbackTicket::query()->create([
            'user_id' => 1,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => 'stale resolved',
            'body' => 'body',
            'status' => FeedbackTicket::STATUS_RESOLVED,
        ]);

        FeedbackTicketActivity::query()->create([
            'feedback_ticket_id' => $ticket->id,
            'user_id' => 2,
            'type' => FeedbackTicketActivity::TYPE_STATUS_CHANGED,
            'meta' => ['from' => 'in_progress', 'to' => 'resolved'],
        ]);

        Carbon::setTestNow();

        $result = $this->service->closeEligibleTickets(now());

        $this->assertSame(1, $result['closed']);
        $this->assertSame(FeedbackTicket::STATUS_CLOSED, $ticket->fresh()->status);
    }

    public function test_reporter_reply_after_resolved_skips_auto_close(): void
    {
        Carbon::setTestNow(now()->subHours(48));

        $ticket = FeedbackTicket::query()->create([
            'user_id' => 9,
            'type' => FeedbackTicket::TYPE_BUG,
            'subject' => 'replied',
            'body' => 'body',
            'status' => FeedbackTicket::STATUS_RESOLVED,
        ]);

        FeedbackTicketActivity::query()->create([
            'feedback_ticket_id' => $ticket->id,
            'user_id' => 2,
            'type' => FeedbackTicketActivity::TYPE_STATUS_CHANGED,
            'meta' => ['from' => 'pending', 'to' => 'resolved'],
        ]);

        Carbon::setTestNow(now()->addHours(47));

        FeedbackTicketActivity::query()->create([
            'feedback_ticket_id' => $ticket->id,
            'user_id' => 9,
            'type' => FeedbackTicketActivity::TYPE_COMMENT,
            'body' => 'ยังไม่หาย',
        ]);

        Carbon::setTestNow(now()->addHour());

        $this->assertFalse($this->service->isEligibleForAutoClose($ticket->fresh()->load('activities'), now()));
    }

    public function test_missing_tickets_table_does_not_throw(): void
    {
        Schema::dropIfExists('tb_feedback_ticket_activities');
        Schema::dropIfExists('tb_feedback_tickets');
        SchemaCache::reset();

        $result = $this->service->closeEligibleTickets();

        $this->assertSame(['closed' => 0, 'skipped' => 0], $result);
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('tb_feedback_ticket_activities');
        Schema::dropIfExists('tb_feedback_tickets');
        Schema::dropIfExists('tb_audit_logs');

        Schema::create('tb_feedback_tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('type', 64)->default('bug');
            $table->string('subject');
            $table->text('body')->nullable();
            $table->string('status', 30)->default('pending');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_feedback_ticket_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_ticket_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('type', 30);
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action')->nullable();
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }
}
