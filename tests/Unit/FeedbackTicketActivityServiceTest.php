<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Services\FeedbackTicketActivityService;
use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class FeedbackTicketActivityServiceTest extends TestCase
{
    private FeedbackTicketActivityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        SchemaCache::reset();
        Model::shouldBeStrict(true);
        $this->service = new FeedbackTicketActivityService;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_log_created_backdates_timestamps_under_strict_mode(): void
    {
        $createdAt = Carbon::parse('2026-10-01 08:30:00', config('app.timezone'));
        Carbon::setTestNow($createdAt);

        $ticket = FeedbackTicket::query()->create([
            'user_id' => 1,
            'type' => FeedbackTicket::TYPE_BUG,
            'priority' => 'high',
            'subject' => 'auto log ticket',
            'body' => 'stack trace',
            'status' => FeedbackTicket::STATUS_PENDING,
            'admin_note' => FeedbackTicket::ADMIN_NOTE_AUTO_LOG,
        ]);

        Carbon::setTestNow($createdAt->copy()->addHour());

        $activity = $this->service->logCreated($ticket->fresh());

        $this->assertSame(FeedbackTicketActivity::TYPE_CREATED, $activity->type);
        $this->assertTrue($activity->created_at->equalTo($createdAt));
        $this->assertTrue($activity->updated_at->equalTo($createdAt));
        $this->assertTrue((bool) data_get($activity->meta, 'auto_from_log'));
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
            $table->string('priority', 30)->nullable();
            $table->string('subject');
            $table->text('body')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('admin_note')->nullable();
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
