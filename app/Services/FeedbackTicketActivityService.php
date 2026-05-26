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

        return $ticket->activities()->create([
            'user_id' => $ticket->isSystemAutoReporter() ? null : $ticket->user_id,
            'type' => FeedbackTicketActivity::TYPE_CREATED,
            'body' => $ticket->body,
            'meta' => $meta,
            'created_at' => $ticket->created_at,
            'updated_at' => $ticket->created_at,
        ]);
    }

    public function logComment(FeedbackTicket $ticket, User $user, string $body): FeedbackTicketActivity
    {
        return $ticket->activities()->create([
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

        return $ticket->activities()->create([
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
        return $ticket->activities()->create([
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
        return $ticket->activities()->create([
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

        return $ticket->activities()->create([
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
        return $ticket->activities()->create([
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
                $ticket->activities()->create([
                    'user_id' => $ticket->user_id,
                    'type' => FeedbackTicketActivity::TYPE_ATTACHMENT_ADDED,
                    'meta' => [
                        'attachment_id' => $attachment->id,
                        'original_name' => $attachment->original_name,
                    ],
                    'created_at' => $attachment->created_at ?? $ticket->created_at,
                    'updated_at' => $attachment->created_at ?? $ticket->created_at,
                ]);
            }

            if ($ticket->admin_note) {
                $ticket->activities()->create([
                    'user_id' => $ticket->updated_by,
                    'type' => FeedbackTicketActivity::TYPE_COMMENT,
                    'body' => $ticket->admin_note,
                    'created_at' => $ticket->updated_at,
                    'updated_at' => $ticket->updated_at,
                ]);
            }

            if ($ticket->status !== FeedbackTicket::STATUS_PENDING
                && $ticket->updated_at
                && $ticket->updated_at->ne($ticket->created_at)) {
                $ticket->activities()->create([
                    'user_id' => $ticket->updated_by,
                    'type' => FeedbackTicketActivity::TYPE_STATUS_CHANGED,
                    'meta' => [
                        'from' => FeedbackTicket::STATUS_PENDING,
                        'to' => $ticket->status,
                    ],
                    'created_at' => $ticket->updated_at,
                    'updated_at' => $ticket->updated_at,
                ]);
            }
        });
    }
}
