<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Support\SchemaCache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeedbackTicketAutoCloseService
{
    public function __construct(
        protected FeedbackTicketActivityService $activityService,
        protected FeedbackNotificationService $notificationService,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('feedback.auto_close.enabled', true);
    }

    public function resolvedHours(): int
    {
        return max(1, (int) config('feedback.auto_close.resolved_hours', 24));
    }

    /**
     * เวลาที่เปลี่ยนเป็น "แก้ไขแล้ว" ล่าสุด
     */
    public function resolvedAt(FeedbackTicket $ticket): ?Carbon
    {
        $ticket->loadMissing('activities');

        $activity = $ticket->activities
            ->filter(function ($row): bool {
                if ((string) $row->type !== FeedbackTicketActivity::TYPE_STATUS_CHANGED) {
                    return false;
                }
                $meta = is_array($row->meta) ? $row->meta : [];

                return ($meta['to'] ?? null) === FeedbackTicket::STATUS_RESOLVED;
            })
            ->sortByDesc(fn ($row) => $row->created_at?->getTimestamp() ?? 0)
            ->first();

        if ($activity?->created_at) {
            return $activity->created_at;
        }

        if ($ticket->status === FeedbackTicket::STATUS_RESOLVED && $ticket->updated_at) {
            return $ticket->updated_at;
        }

        return null;
    }

    /**
     * ผู้แจ้งตอบกลับหลังสถานะแก้ไขแล้ว (ข้อความหรือแนบไฟล์)
     */
    public function hasReporterResponseSince(FeedbackTicket $ticket, Carbon $since): bool
    {
        if (! $ticket->user_id) {
            return false;
        }

        return $ticket->activities()
            ->where('user_id', $ticket->user_id)
            ->where('created_at', '>', $since)
            ->whereIn('type', [
                FeedbackTicketActivity::TYPE_COMMENT,
                FeedbackTicketActivity::TYPE_ATTACHMENT_ADDED,
            ])
            ->exists();
    }

    public function isEligibleForAutoClose(FeedbackTicket $ticket, ?Carbon $now = null): bool
    {
        if ($ticket->status !== FeedbackTicket::STATUS_RESOLVED) {
            return false;
        }

        $resolvedAt = $this->resolvedAt($ticket);
        if (! $resolvedAt) {
            return false;
        }

        $now = $now ?? now();
        if ($resolvedAt->copy()->addHours($this->resolvedHours())->isAfter($now)) {
            return false;
        }

        return ! $this->hasReporterResponseSince($ticket, $resolvedAt);
    }

    /**
     * @return array{closed: int, skipped: int}
     */
    public function closeEligibleTickets(?Carbon $now = null): array
    {
        if (! $this->isEnabled()) {
            return ['closed' => 0, 'skipped' => 0];
        }

        if (! SchemaCache::hasTable('tb_feedback_tickets')) {
            return ['closed' => 0, 'skipped' => 0];
        }

        $now = $now ?? now();
        $closed = 0;
        $skipped = 0;

        FeedbackTicket::query()
            ->where('status', FeedbackTicket::STATUS_RESOLVED)
            ->orderBy('id')
            ->chunkById(50, function ($tickets) use ($now, &$closed, &$skipped) {
                foreach ($tickets as $ticket) {
                    try {
                        $ticket->loadMissing('activities');
                        if (! $this->isEligibleForAutoClose($ticket, $now)) {
                            $skipped++;

                            continue;
                        }

                        if ($this->closeTicket($ticket, $now)) {
                            $closed++;
                        } else {
                            $skipped++;
                        }
                    } catch (\Throwable $e) {
                        $skipped++;
                        Log::warning('feedback auto-close skipped ticket', [
                            'ticket_id' => $ticket->id ?? null,
                            'message' => $e->getMessage(),
                        ]);
                    }
                }
            });

        return ['closed' => $closed, 'skipped' => $skipped];
    }

    public function closeTicket(FeedbackTicket $ticket, ?Carbon $now = null): bool
    {
        if ($ticket->status !== FeedbackTicket::STATUS_RESOLVED) {
            return false;
        }

        $resolvedAt = $this->resolvedAt($ticket);
        if (! $resolvedAt || $this->hasReporterResponseSince($ticket, $resolvedAt)) {
            return false;
        }

        $now = $now ?? now();
        $hours = $this->resolvedHours();

        DB::transaction(function () use ($ticket, $resolvedAt, $now, $hours) {
            $from = $ticket->status;

            $ticket->update([
                'status' => FeedbackTicket::STATUS_CLOSED,
                'updated_by' => null,
            ]);

            $this->activityService->logSystemStatusChange(
                $ticket,
                $from,
                FeedbackTicket::STATUS_CLOSED,
                [
                    'auto' => true,
                    'reason' => 'no_reporter_response',
                    'resolved_hours' => $hours,
                    'resolved_at' => $resolvedAt->toIso8601String(),
                    'closed_at' => $now->toIso8601String(),
                ]
            );

            AuditLog::logActivity(
                'feedback_auto_close',
                'ปิดเคสอัตโนมัติคำขอ #'.$ticket->id
                    .' (ผู้แจ้งไม่ตอบกลับภายใน '.$hours.' ชม. หลังสถานะแก้ไขแล้ว)',
                [
                    'ticket_id' => $ticket->id,
                    'subject' => $ticket->subject,
                    'from_status' => $from,
                    'to_status' => FeedbackTicket::STATUS_CLOSED,
                    'resolved_at' => $resolvedAt->toIso8601String(),
                    'closed_at' => $now->toIso8601String(),
                    'resolved_hours' => $hours,
                    'reporter_user_id' => $ticket->user_id,
                ],
                $ticket,
                null
            );
        });

        $ticket->refresh();
        try {
            $this->notificationService->autoClosedBySystem($ticket, $resolvedAt, $hours);
        } catch (\Throwable $e) {
            Log::warning('feedback auto-close notification failed', [
                'ticket_id' => $ticket->id,
                'message' => $e->getMessage(),
            ]);
        }

        return true;
    }
}
