<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Models\FeedbackTicketAttachment;
use App\Models\User;
use App\Support\FeedbackAttachmentFilename;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class FeedbackAttachmentStore
{
    public function __construct(
        private readonly FeedbackAttachmentProcessor $attachmentProcessor,
        private readonly FeedbackTicketActivityService $activityService,
    ) {}

    /**
     * @param  array<int, UploadedFile|null>  $files
     */
    public function store(
        FeedbackTicket $ticket,
        array $files,
        User $user,
        ?FeedbackTicketActivity $activity = null
    ): void {
        $sequence = $ticket->attachments()->count();

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            try {
                $processed = $this->attachmentProcessor->process($file);
            } catch (\RuntimeException $e) {
                throw ValidationException::withMessages([
                    'attachments' => [$e->getMessage()],
                ]);
            }

            $sequence++;
            $storedName = FeedbackAttachmentFilename::make(
                (int) $ticket->id,
                $sequence,
                $processed['extension']
            );
            $path = 'feedback/'.$ticket->id.'/'.$storedName;
            Storage::disk('public')->put($path, $processed['contents']);

            $attachment = FeedbackTicketAttachment::create([
                'feedback_ticket_id' => $ticket->id,
                'feedback_ticket_activity_id' => $activity?->id,
                'disk' => 'public',
                'path' => $path,
                'original_name' => $storedName,
                'mime_type' => $processed['mime_type'],
                'size_bytes' => strlen($processed['contents']),
            ]);

            if (! $activity) {
                $this->activityService->logAttachmentAdded($ticket, $user, $attachment);
            }
        }
    }
}
