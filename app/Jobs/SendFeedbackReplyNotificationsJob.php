<?php

namespace App\Jobs;

use App\Models\FeedbackTicket;
use App\Models\User;
use App\Services\FeedbackNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendFeedbackReplyNotificationsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $ticketId,
        public int $userId,
        public bool $assignmentChanged,
        public ?int $assignFrom,
        public ?int $newAssignee,
        public bool $statusChanged,
        public ?string $newStatus,
        public string $statusFrom,
        public bool $hadReply,
        public bool $isAdmin,
        public string $message,
        public bool $hasFiles,
    ) {}

    public function handle(FeedbackNotificationService $notificationService): void
    {
        $ticket = FeedbackTicket::query()->find($this->ticketId);
        $user = User::query()->find($this->userId);

        if (! $ticket || ! $user) {
            return;
        }

        app()->instance('notifications.after_response', true);

        try {
            if ($this->assignmentChanged) {
                $notificationService->ticketAssigned($ticket, $user, $this->assignFrom, $this->newAssignee);
            }

            if ($this->statusChanged && $this->newStatus) {
                $notificationService->statusChanged($ticket, $user, $this->statusFrom, $this->newStatus);
            }

            if ($this->hadReply) {
                if ($this->isAdmin) {
                    $notificationService->staffReplied($ticket, $user, $this->message, $this->hasFiles);
                } else {
                    $notificationService->reporterReplied($ticket, $user, $this->message, $this->hasFiles);
                }
            }
        } finally {
            app()->forgetInstance('notifications.after_response');
        }
    }
}
