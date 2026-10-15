<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Actions\ReplyFeedbackTicket;
use App\Models\FeedbackTicket;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

final class ReplyFeedbackTicketActionTest extends TestCase
{
    public function test_empty_reply_throws_validation_exception(): void
    {
        $user = Mockery::mock(User::class)->shouldIgnoreMissing();
        $user->shouldReceive('canManageFeedbackTickets')->andReturn(false);

        $ticket = new FeedbackTicket;
        $ticket->forceFill([
            'id' => 10,
            'status' => FeedbackTicket::STATUS_PENDING,
            'assigned_to' => null,
        ]);
        $ticket->syncOriginal();

        $action = $this->app->make(ReplyFeedbackTicket::class);

        try {
            $action->handle($user, $ticket, ['message' => ''], []);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('message', $e->errors());
        }
    }
}
