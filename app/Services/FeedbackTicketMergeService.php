<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Models\FeedbackTicketAttachment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeedbackTicketMergeService
{
    public function __construct(
        protected FeedbackTicketActivityService $activityService,
    ) {}

    /**
     * @param  array<int>  $duplicateIds
     * @return array{primary: FeedbackTicket, merged_ids: array<int>}
     */
    public function merge(User $actor, FeedbackTicket $primary, array $duplicateIds): array
    {
        $duplicateIds = array_values(array_unique(array_map('intval', $duplicateIds)));
        $duplicateIds = array_values(array_diff($duplicateIds, [(int) $primary->id]));

        if ($duplicateIds === []) {
            throw ValidationException::withMessages([
                'ticket_ids' => ['กรุณาเลือกเคสที่จะรวมอย่างน้อย 1 รายการ (ไม่รวมเคสหลัก)'],
            ]);
        }

        if ($primary->merged_into_id) {
            throw ValidationException::withMessages([
                'primary_id' => ['เคสหลักนี้ถูกรวมเข้าเคสอื่นแล้ว ไม่สามารถใช้เป็นเคสหลักได้'],
            ]);
        }

        $duplicates = FeedbackTicket::query()
            ->whereIn('id', $duplicateIds)
            ->get();

        if ($duplicates->count() !== count($duplicateIds)) {
            throw ValidationException::withMessages([
                'ticket_ids' => ['พบคำขอที่เลือกไม่ครบหรือไม่มีในระบบ'],
            ]);
        }

        foreach ($duplicates as $duplicate) {
            if ($duplicate->merged_into_id) {
                throw ValidationException::withMessages([
                    'ticket_ids' => ['คำขอ #'.$duplicate->id.' ถูกรวมไปแล้ว'],
                ]);
            }
        }

        $mergedIds = [];

        DB::transaction(function () use ($actor, $primary, $duplicates, &$mergedIds) {
            foreach ($duplicates as $duplicate) {
                $this->mergeOne($actor, $primary, $duplicate);
                $mergedIds[] = (int) $duplicate->id;
            }
        });

        AuditLog::logActivity(
            'feedback_merge',
            'รวมคำขอ #'.implode(', #', $mergedIds).' เข้าเคสหลัก #'.$primary->id,
            [
                'primary_id' => $primary->id,
                'merged_ids' => $mergedIds,
                'actor_id' => $actor->id,
            ],
            $primary,
            (int) $actor->id
        );

        return [
            'primary' => $primary->fresh(),
            'merged_ids' => $mergedIds,
        ];
    }

    protected function mergeOne(User $actor, FeedbackTicket $primary, FeedbackTicket $duplicate): void
    {
        $fromStatus = $duplicate->status;

        FeedbackTicketActivity::query()
            ->where('feedback_ticket_id', $duplicate->id)
            ->update(['feedback_ticket_id' => $primary->id]);

        FeedbackTicketAttachment::query()
            ->where('feedback_ticket_id', $duplicate->id)
            ->update(['feedback_ticket_id' => $primary->id]);

        $primary->activities()->create([
            'user_id' => $actor->id,
            'type' => FeedbackTicketActivity::TYPE_MERGED,
            'body' => null,
            'meta' => [
                'direction' => 'into',
                'from_ticket_id' => $duplicate->id,
                'from_subject' => $duplicate->subject,
                'from_status' => $fromStatus,
                'from_created_at' => $duplicate->created_at?->toIso8601String(),
            ],
        ]);

        $duplicate->activities()->create([
            'user_id' => $actor->id,
            'type' => FeedbackTicketActivity::TYPE_MERGED,
            'body' => null,
            'meta' => [
                'direction' => 'from',
                'to_ticket_id' => $primary->id,
                'to_subject' => $primary->subject,
            ],
        ]);

        if ($fromStatus !== FeedbackTicket::STATUS_CLOSED) {
            $this->activityService->logStatusChange(
                $duplicate,
                $actor,
                $fromStatus,
                FeedbackTicket::STATUS_CLOSED
            );
        }

        $duplicate->update([
            'status' => FeedbackTicket::STATUS_CLOSED,
            'merged_into_id' => $primary->id,
            'updated_by' => $actor->id,
        ]);
    }

    /**
     * ตัวเลือกเคสหลักสำหรับรวม (ยังไม่ถูกรวมไป)
     *
     * @return Collection<int, FeedbackTicket>
     */
    public function mergeCandidates(?int $excludeId = null): Collection
    {
        $query = FeedbackTicket::query()
            ->whereNull('merged_into_id')
            ->orderByDesc('created_at')
            ->limit(200);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->get(['id', 'subject', 'status', 'user_id', 'created_at']);
    }
}
