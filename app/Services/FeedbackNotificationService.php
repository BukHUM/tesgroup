<?php

namespace App\Services;

use App\Http\Controllers\NotificationController;
use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * แจ้งเตือนคำขอ feedback — เฉพาะผู้ที่เกี่ยวข้อง (ไม่ broadcast ทั้งระบบ)
 *
 * กฎผู้รับ:
 * - คำขอใหม่ → ทีมจัดการคำขอ (feedback_tickets) ยกเว้นผู้ส่งเอง
 * - เปลี่ยนสถานะ → ผู้แจ้ง (เจ้าของคำขอ) เสมอ
 * - ทีมงานตอบ / แนบไฟล์ → ผู้แจ้ง ยกเว้นผู้แจ้งเป็นคนทำเอง
 * - ผู้แจ้งตอบเพิ่ม → ทีมงานที่เคยมีส่วนร่วมในเคสนั้น; ถ้ายังไม่มี → ทีมจัดการคำขอทั้งหมด (ยกเว้นผู้ส่ง)
 */
class FeedbackNotificationService
{
    public function ticketCreated(FeedbackTicket $ticket, User $actor): void
    {
        $ticket->loadMissing('user');
        $reporterName = $ticket->reporterLabel();
        $message = $ticket->isSystemAutoReporter()
            ? "{$reporterName}: {$ticket->subject}"
            : "{$reporterName} ".FeedbackTicket::typeLabel($ticket->type).": {$ticket->subject}";

        $exceptUserId = $ticket->isSystemAutoReporter() ? (int) $actor->id : (int) $ticket->user_id;

        $this->notifyUsers(
            $this->feedbackManagerIds($exceptUserId),
            'feedback_ticket_created',
            'คำขอใหม่ #'.$ticket->id,
            $message,
            $this->ticketData($ticket)
        );
    }

    public function autoClosedBySystem(FeedbackTicket $ticket, \Illuminate\Support\Carbon $resolvedAt, int $hours): void
    {
        $reporterId = (int) $ticket->user_id;
        if ($reporterId < 1) {
            return;
        }

        $title = 'ปิดเคสคำขอ #'.$ticket->id;
        $message = 'ระบบปิดเคสอัตโนมัติ เนื่องจากไม่มีการตอบกลับจากผู้แจ้งภายใน '
            .$hours.' ชั่วโมง หลังสถานะ「แก้ไขแล้ว」';
        $data = array_merge($this->ticketData($ticket), [
            'from_status' => FeedbackTicket::STATUS_RESOLVED,
            'to_status' => FeedbackTicket::STATUS_CLOSED,
            'auto_closed' => true,
            'resolved_at' => $resolvedAt->toIso8601String(),
        ]);

        $this->notifyUsers([$reporterId], 'feedback_ticket_status', $title, $message, $data);

        $staffIds = array_values(array_filter(
            $this->staffParticipantIds($ticket, 0),
            fn (int $id) => $id !== $reporterId
        ));
        if ($staffIds !== []) {
            $this->notifyUsers($staffIds, 'feedback_ticket_status', $title, $message, $data);
        }
    }

    public function statusChanged(FeedbackTicket $ticket, User $actor, string $from, string $to): void
    {
        $reporterId = (int) $ticket->user_id;
        if ($reporterId < 1) {
            return;
        }

        $actorName = $actor->display_name ?? $actor->uname;
        $title = 'อัปเดตสถานะคำขอ #'.$ticket->id;
        $message = "{$actorName} เปลี่ยนสถานะเป็น ".FeedbackTicket::statusLabel($to)
            .' (เดิม: '.FeedbackTicket::statusLabel($from).')';
        $data = array_merge($this->ticketData($ticket), [
            'from_status' => $from,
            'to_status' => $to,
        ]);

        $this->notifyUsers([$reporterId], 'feedback_ticket_status', $title, $message, $data);

        $otherStaffIds = array_values(array_filter(
            $this->staffParticipantIds($ticket, $actor->id),
            fn (int $id) => $id !== $reporterId
        ));
        if ($otherStaffIds !== []) {
            $this->notifyUsers($otherStaffIds, 'feedback_ticket_status', $title, $message, $data);
        }
    }

    public function staffReplied(FeedbackTicket $ticket, User $actor, string $message, bool $hasFiles): void
    {
        if ((int) $ticket->user_id === (int) $actor->id) {
            return;
        }

        $actorName = $actor->display_name ?? $actor->uname;
        $preview = $this->messagePreview($message, $hasFiles);

        $this->notifyUsers(
            [(int) $ticket->user_id],
            'feedback_ticket_reply_staff',
            'ทีมงานตอบกลับคำขอ #'.$ticket->id,
            "{$actorName}: {$preview}",
            $this->ticketData($ticket)
        );
    }

    public function ticketAssigned(FeedbackTicket $ticket, User $actor, ?int $fromId, ?int $toId): void
    {
        $ticket->loadMissing(['user', 'assignedToUser']);
        $actorName = $actor->display_name ?? $actor->uname;
        $data = $this->ticketData($ticket);
        $title = 'มอบหมายคำขอ #'.$ticket->id;

        if ($toId) {
            $assigneeName = $ticket->assignedToUser?->display_name ?? $ticket->assignedToUser?->uname ?? '-';
            $message = "{$actorName} มอบหมายให้ {$assigneeName} ดำเนินการ";

            if ((int) $toId !== (int) $actor->id) {
                $this->notifyUsers([(int) $toId], 'feedback_ticket_assigned', $title, $message, $data);
            }

            $reporterId = (int) $ticket->user_id;
            if ($reporterId > 0 && $reporterId !== (int) $actor->id) {
                $this->notifyUsers([$reporterId], 'feedback_ticket_assigned', $title, $message, $data);
            }
        } elseif ($fromId && (int) $fromId !== (int) $actor->id) {
            $this->notifyUsers(
                [(int) $fromId],
                'feedback_ticket_assigned',
                'ยกเลิกการมอบหมายคำขอ #'.$ticket->id,
                "{$actorName} ยกเลิกการมอบหมายคำขอนี้",
                $data
            );
        }
    }

    public function reporterReplied(FeedbackTicket $ticket, User $actor, string $message, bool $hasFiles): void
    {
        $preview = $this->messagePreview($message, $hasFiles);
        $actorName = $actor->display_name ?? $actor->uname;

        $recipientIds = $this->staffParticipantIds($ticket, $actor->id);
        if ($recipientIds === []) {
            $recipientIds = $this->feedbackManagerIds($actor->id);
        }

        $this->notifyUsers(
            $recipientIds,
            'feedback_ticket_reply_reporter',
            'ผู้แจ้งตอบเพิ่มในคำขอ #'.$ticket->id,
            "{$actorName}: {$preview}",
            $this->ticketData($ticket)
        );
    }

    /**
     * @return array<int, int>
     */
    protected function feedbackManagerIds(?int $exceptUserId = null): array
    {
        return User::query()
            ->where('inactive', 0)
            ->with('roles')
            ->get()
            ->filter(fn (User $user) => $user->canManageFeedbackTickets())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $exceptUserId === null || $id !== (int) $exceptUserId)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * ทีมงานที่เคยมี activity ในเคส (ไม่รวมผู้แจ้ง)
     *
     * @return array<int, int>
     */
    protected function staffParticipantIds(FeedbackTicket $ticket, ?int $exceptUserId = null): array
    {
        return FeedbackTicketActivity::query()
            ->where('feedback_ticket_id', $ticket->id)
            ->where('user_id', '!=', $ticket->user_id)
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $exceptUserId === null || $id !== (int) $exceptUserId)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $userIds
     */
    protected function notifyUsers(array $userIds, string $type, string $title, string $message, array $data = []): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), fn (int $id) => $id > 0)));
        if ($ids === []) {
            return;
        }

        $context = ['explicit_user_ids' => $ids];
        if (! empty($data['feedback_ticket_id'])) {
            $ticket = FeedbackTicket::query()->find((int) $data['feedback_ticket_id']);
            if ($ticket && (int) $ticket->user_id > 0) {
                $context['reporter_id'] = (int) $ticket->user_id;
            }
        }

        app(NotificationDispatcherService::class)->dispatch(
            $type,
            $title,
            $message,
            $data,
            $context,
        );
    }

    protected function ticketData(FeedbackTicket $ticket): array
    {
        return [
            'feedback_ticket_id' => $ticket->id,
            'url' => route('feedback.show', $ticket),
        ];
    }

    protected function messagePreview(string $message, bool $hasFiles): string
    {
        $text = trim(strip_tags($message));
        if ($text !== '') {
            return Str::limit($text, 120);
        }

        return $hasFiles ? 'แนบไฟล์เพิ่ม' : 'อัปเดตคำขอ';
    }
}
