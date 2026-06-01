<?php

namespace App\Jobs;

use App\Models\FeedbackTicket;
use App\Models\User;
use App\Services\FeedbackNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Schema;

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
    }

    /**
     * ใช้ database queue ถ้ามีตาราง jobs — ไม่รัน SMTP ใน request ตอบกลับ
     */
    public static function preferredConnection(): string
    {
        if (Schema::hasTable('jobs')) {
            return 'database';
        }

        return (string) config('queue.default', 'sync');
    }
}
