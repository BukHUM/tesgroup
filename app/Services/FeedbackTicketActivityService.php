<?php

namespace App\Services;

use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Models\FeedbackTicketAttachment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FeedbackTicketActivityService
{
    public function logCreated(FeedbackTicket $ticket): FeedbackTicketActivity
    {
        $meta = [
            'type' => $ticket->type,
            'priority' => $ticket->priority,
            'subject' => $ticket->subject,
        ];
        if ($ticket->isAutoFromLog()) {
            $meta['auto_from_log'] = true;
        }
        if ($ticket->isAutoFromCustomerSatisfaction()) {
            $meta['auto_from_customer_satisfaction'] = true;
        }

        return $this->createActivity($ticket, [
            'user_id' => $ticket->isSystemAutoReporter() ? null : $ticket->user_id,
            'type' => FeedbackTicketActivity::TYPE_CREATED,
            'body' => $ticket->body,
            'meta' => $meta,
        ], $ticket->created_at);
    }

    public function logComment(FeedbackTicket $ticket, User $user, string $body): FeedbackTicketActivity
    {
        return $this->createActivity($ticket, [
            'user_id' => $user->id,
            'type' => FeedbackTicketActivity::TYPE_COMMENT,
            'body' => $body,
        ]);
    }

    public function logAssigned(
        FeedbackTicket $ticket,
        User $actor,
        ?int $fromUserId,
        ?int $toUserId
    ): FeedbackTicketActivity {
        $fromUser = $fromUserId ? User::find($fromUserId) : null;
        $toUser = $toUserId ? User::find($toUserId) : null;

        return $this->createActivity($ticket, [
            'user_id' => $actor->id,
            'type' => FeedbackTicketActivity::TYPE_ASSIGNED,
            'meta' => [
                'from_id' => $fromUserId,
                'to_id' => $toUserId,
                'from_name' => $fromUser ? ($fromUser->name ?? $fromUser->uname) : null,
                'to_name' => $toUser ? ($toUser->name ?? $toUser->uname) : null,
            ],
        ]);
    }

    public function logStatusChange(
        FeedbackTicket $ticket,
        User $user,
        string $from,
        string $to
    ): FeedbackTicketActivity {
        return $this->createActivity($ticket, [
            'user_id' => $user->id,
            'type' => FeedbackTicketActivity::TYPE_STATUS_CHANGED,
            'meta' => [
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    /**
     * เปลี่ยนสถานะโดยระบบ (เช่น ปิดเคสอัตโนมัติ)
     *
     * @param  array<string, mixed>  $extraMeta
     */
    public function logSystemStatusChange(
        FeedbackTicket $ticket,
        string $from,
        string $to,
        array $extraMeta = []
    ): FeedbackTicketActivity {
        return $this->createActivity($ticket, [
            'user_id' => null,
            'type' => FeedbackTicketActivity::TYPE_STATUS_CHANGED,
            'meta' => array_merge([
                'from' => $from,
                'to' => $to,
                'system' => true,
            ], $extraMeta),
        ]);
    }

    /**
     * @param  array{at?: string, level?: string, summary?: string}  $alert
     */
    public function logLogRecurrence(FeedbackTicket $ticket, array $alert, int $occurrenceCount): FeedbackTicketActivity
    {
        $summary = trim((string) ($alert['summary'] ?? ''));
        $at = trim((string) ($alert['at'] ?? ''));
        $level = strtoupper((string) ($alert['level'] ?? 'error'));

        $body = trim(implode("\n", array_filter([
            'ระบบตรวจพบ log error ชนิดเดียวกันเกิดซ้ำ (ครั้งที่ '.$occurrenceCount.')',
            $at !== '' ? 'เวลา: '.$at : null,
            $level !== '' ? 'ระดับ: '.$level : null,
            $summary !== '' ? 'สรุป: '.$summary : null,
        ])));

        return $this->createActivity($ticket, [
            'user_id' => null,
            'type' => FeedbackTicketActivity::TYPE_LOG_RECURRENCE,
            'body' => $body,
            'meta' => [
                'auto_from_log' => true,
                'occurrence_count' => $occurrenceCount,
                'at' => $at,
                'level' => strtolower((string) ($alert['level'] ?? '')),
                'summary' => $summary,
            ],
        ]);
    }

    public function logAttachmentAdded(
        FeedbackTicket $ticket,
        User $user,
        FeedbackTicketAttachment $attachment
    ): FeedbackTicketActivity {
        return $this->createActivity($ticket, [
            'user_id' => $user->id,
            'type' => FeedbackTicketActivity::TYPE_ATTACHMENT_ADDED,
            'meta' => [
                'attachment_id' => $attachment->id,
                'original_name' => $attachment->original_name,
            ],
        ]);
    }

    /**
     * สร้าง timeline จากข้อมูลเดิม (ครั้งเดียวต่อ ticket)
     */
    public function backfillLegacyTimeline(FeedbackTicket $ticket): void
    {
        if ($ticket->relationLoaded('activities') && $ticket->activities->isNotEmpty()) {
            return;
        }

        if (! $ticket->relationLoaded('activities') && $ticket->activities()->exists()) {
            return;
        }

        DB::transaction(function () use ($ticket) {
            $this->logCreated($ticket);

            foreach ($ticket->attachments as $attachment) {
                $this->createActivity($ticket, [
                    'user_id' => $ticket->user_id,
                    'type' => FeedbackTicketActivity::TYPE_ATTACHMENT_ADDED,
                    'meta' => [
                        'attachment_id' => $attachment->id,
                        'original_name' => $attachment->original_name,
                    ],
                ], $attachment->created_at ?? $ticket->created_at);
            }

            if ($ticket->admin_note) {
                $this->createActivity($ticket, [
                    'user_id' => $ticket->updated_by,
                    'type' => FeedbackTicketActivity::TYPE_COMMENT,
                    'body' => $ticket->admin_note,
                ], $ticket->updated_at);
            }

            if ($ticket->status !== FeedbackTicket::STATUS_PENDING
                && $ticket->updated_at
                && $ticket->updated_at->ne($ticket->created_at)) {
                $this->createActivity($ticket, [
                    'user_id' => $ticket->updated_by,
                    'type' => FeedbackTicketActivity::TYPE_STATUS_CHANGED,
                    'meta' => [
                        'from' => FeedbackTicket::STATUS_PENDING,
                        'to' => $ticket->status,
                    ],
                ], $ticket->updated_at);
            }
        });
    }

    /**
     * Create activity without mass-assigning timestamps (Model::shouldBeStrict).
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createActivity(
        FeedbackTicket $ticket,
        array $attributes,
        mixed $occurredAt = null,
    ): FeedbackTicketActivity {
        $activity = $ticket->activities()->make($attributes);

        if ($occurredAt !== null) {
            $activity->created_at = $occurredAt;
            $activity->updated_at = $occurredAt;
        }

        $activity->save();

        return $activity;
    }
}
