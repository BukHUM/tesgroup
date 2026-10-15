<?php

declare(strict_types=1);

namespace App\Actions;

use App\Jobs\SendFeedbackReplyNotificationsJob;
use App\Models\FeedbackTicket;
use App\Models\User;
use App\Services\FeedbackAttachmentStore;
use App\Services\FeedbackTicketActivityService;
use App\Services\FeedbackTicketStaffService;
use App\Support\FeedbackPendingNotifications;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One business write: reply / update status / assign on a feedback ticket.
 *
 * @phpstan-type ReplyResult array{
 *   ticket: FeedbackTicket,
 *   activity_ids_before: \Illuminate\Support\Collection<int, int|string>,
 *   assignment_changed: bool,
 *   assign_from: int|null,
 *   new_assignee: int|null,
 *   status_changed: bool,
 *   new_status: string|null,
 *   status_from: string,
 *   had_reply: bool,
 *   is_admin: bool,
 *   message: string,
 *   has_files: bool
 * }
 */
final class ReplyFeedbackTicket
{
    public function __construct(
        private readonly FeedbackTicketActivityService $activityService,
        private readonly FeedbackAttachmentStore $attachmentStore,
        private readonly FeedbackTicketStaffService $staffService,
    ) {}

    /**
     * @param  array{message?: string|null, status?: string|null, assigned_to?: int|string|null}  $data
     * @param  array<int, UploadedFile|null>  $files
     * @return ReplyResult
     */
    public function handle(User $user, FeedbackTicket $ticket, array $data, array $files = []): array
    {
        $isAdmin = $user->canManageFeedbackTickets();
        $message = trim((string) ($data['message'] ?? ''));
        $hasFiles = count(array_filter($files)) > 0;

        $submittedStatus = $isAdmin ? (($data['status'] ?? null) ?: null) : null;
        $statusWillChange = $submittedStatus && $submittedStatus !== $ticket->status;
        $newStatus = $statusWillChange ? $submittedStatus : null;

        $newAssignee = null;
        $assignmentChanged = false;
        if ($isAdmin && filled($data['assigned_to'] ?? null)) {
            $newAssignee = (int) $data['assigned_to'];
            if (! $this->staffService->isAssignableUser($newAssignee)) {
                throw ValidationException::withMessages([
                    'assigned_to' => ['ผู้รับมอบหมายต้องมีสิทธิ์จัดการคำขอ'],
                ]);
            }
            $assignmentChanged = (int) ($ticket->assigned_to ?? 0) !== $newAssignee;
        }

        if ($message === '' && ! $statusWillChange && ! $hasFiles && ! $assignmentChanged) {
            throw ValidationException::withMessages([
                'message' => ['กรุณาพิมพ์ข้อความ เปลี่ยนสถานะ มอบหมาย หรือแนบไฟล์'],
            ]);
        }

        $activityIdsBefore = $ticket->activities()->pluck('id');
        $statusFrom = $ticket->status;
        $statusChanged = false;
        $assignFrom = $ticket->assigned_to ? (int) $ticket->assigned_to : null;

        DB::transaction(function () use (
            $ticket,
            $message,
            $newStatus,
            $hasFiles,
            $user,
            &$statusChanged,
            $assignmentChanged,
            $newAssignee,
            $assignFrom,
            $files,
            $statusFrom
        ) {
            $commentActivity = null;
            $ticketUpdates = ['updated_by' => $user->id];

            if ($newStatus && $newStatus !== $ticket->status) {
                $ticketUpdates['status'] = $newStatus;
                $statusChanged = true;
            }

            if ($message !== '' && $user->canManageFeedbackTickets()) {
                $ticketUpdates['admin_note'] = $message;
            }

            if ($assignmentChanged) {
                $ticketUpdates['assigned_to'] = $newAssignee;
            }

            $needsTicketUpdate = $statusChanged
                || ($message !== '' && $user->canManageFeedbackTickets())
                || $assignmentChanged;

            if ($needsTicketUpdate) {
                $ticket->update($ticketUpdates);
            }

            if ($statusChanged) {
                $this->activityService->logStatusChange($ticket, $user, $statusFrom, $newStatus);
            }

            if ($message !== '') {
                $commentActivity = $this->activityService->logComment($ticket, $user, $message);
            }

            if ($hasFiles) {
                if (! $commentActivity) {
                    $commentActivity = $this->activityService->logComment($ticket, $user, '');
                }
                $this->attachmentStore->store($ticket, $files, $user, $commentActivity);
            }

            if ($assignmentChanged) {
                $this->activityService->logAssigned($ticket, $user, $assignFrom, $newAssignee);
            }
        });

        $ticket->refresh();
        $hadReply = $message !== '' || $hasFiles;

        $this->scheduleNotifications(
            $ticket,
            $user,
            $assignmentChanged,
            $assignFrom,
            $newAssignee,
            $statusChanged,
            $newStatus,
            $statusFrom,
            $hadReply,
            $isAdmin,
            $message,
            $hasFiles,
        );

        return [
            'ticket' => $ticket,
            'activity_ids_before' => $activityIdsBefore,
            'assignment_changed' => $assignmentChanged,
            'assign_from' => $assignFrom,
            'new_assignee' => $newAssignee,
            'status_changed' => $statusChanged,
            'new_status' => $newStatus,
            'status_from' => $statusFrom,
            'had_reply' => $hadReply,
            'is_admin' => $isAdmin,
            'message' => $message,
            'has_files' => $hasFiles,
        ];
    }

    private function scheduleNotifications(
        FeedbackTicket $ticket,
        User $user,
        bool $assignmentChanged,
        ?int $assignFrom,
        ?int $newAssignee,
        bool $statusChanged,
        ?string $newStatus,
        string $statusFrom,
        bool $hadReply,
        bool $isAdmin,
        string $message,
        bool $hasFiles,
    ): void {
        if (! $assignmentChanged && ! ($statusChanged && $newStatus) && ! $hadReply) {
            return;
        }

        FeedbackPendingNotifications::queueReply(new SendFeedbackReplyNotificationsJob(
            $ticket->id,
            $user->id,
            $assignmentChanged,
            $assignFrom,
            $newAssignee,
            $statusChanged,
            $newStatus,
            $statusFrom,
            $hadReply,
            $isAdmin,
            $message,
            $hasFiles,
        ));
    }
}
