<?php

namespace App\Jobs;

use App\Models\FeedbackTicket;
use App\Models\User;
use App\Services\FeedbackNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendFeedbackStoreNotificationsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $ticketId,
        public int $actorId,
    ) {}

    public function handle(FeedbackNotificationService $notificationService): void
    {
        $ticket = FeedbackTicket::query()->find($this->ticketId);
        $actor = User::query()->find($this->actorId);

        if (! $ticket || ! $actor) {
            return;
        }

        app()->instance('notifications.after_response', true);

        try {
            $notificationService->ticketCreated($ticket, $actor);
        } finally {
            app()->forgetInstance('notifications.after_response');
        }
    }
}
