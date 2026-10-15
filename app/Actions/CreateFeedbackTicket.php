<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\FeedbackTicket;
use App\Models\User;
use App\Services\FeedbackAttachmentStore;
use App\Services\FeedbackTicketActivityService;
use App\Services\FeedbackTicketSubmissionGuard;
use App\Support\FeedbackHtml;
use App\Support\FeedbackPendingNotifications;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One business write: create a feedback ticket (or return a recent duplicate).
 */
final class CreateFeedbackTicket
{
    public function __construct(
        private readonly FeedbackTicketActivityService $activityService,
        private readonly FeedbackAttachmentStore $attachmentStore,
        private readonly FeedbackTicketSubmissionGuard $submissionGuard,
    ) {}

    /**
     * @param  array{type: string, subject: string, priority?: string|null}  $data
     * @param  array<int, UploadedFile|null>  $files
     * @return array{ticket: FeedbackTicket, duplicate: bool}
     */
    public function handle(User $actor, array $data, string $bodyHtml, array $files = []): array
    {
        if (FeedbackHtml::plainTextLength($bodyHtml) < 1) {
            throw ValidationException::withMessages([
                'body' => ['กรุณากรอกรายละเอียด'],
            ]);
        }

        $lock = $this->submissionGuard->acquireStoreLock(
            (int) $actor->id,
            $data['type'],
            $data['subject'],
            $bodyHtml
        );

        $lock->block($this->submissionGuard->lockSeconds());

        try {
            $existing = $this->submissionGuard->findRecentDuplicate(
                (int) $actor->id,
                $data['type'],
                $data['subject'],
                $bodyHtml
            );

            if ($existing) {
                return ['ticket' => $existing, 'duplicate' => true];
            }

            $ticket = null;

            DB::transaction(function () use ($data, $bodyHtml, $actor, $files, &$ticket) {
                $ticket = FeedbackTicket::create([
                    'user_id' => $actor->id,
                    'type' => $data['type'],
                    'subject' => $data['subject'],
                    'body' => $bodyHtml,
                    'status' => FeedbackTicket::STATUS_PENDING,
                    'priority' => $data['priority'] ?? 'normal',
                ]);

                $createdActivity = $this->activityService->logCreated($ticket);
                $this->attachmentStore->store($ticket, $files, $actor, $createdActivity);
            });

            FeedbackPendingNotifications::queueStore($ticket->id, $actor->id);

            return ['ticket' => $ticket, 'duplicate' => false];
        } finally {
            $lock->release();
        }
    }
}
