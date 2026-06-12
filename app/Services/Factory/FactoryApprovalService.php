<?php

namespace App\Services\Factory;

use App\Models\FactoryVisit;
use App\Models\FactoryVisitTransaction;
use App\Services\TransactionCollectionStatusService;
use App\Support\AuditLogRecorder;
use App\Support\FactoryVisitStatus;
use Illuminate\Support\Facades\DB;

class FactoryApprovalService
{
    public function __construct(
        private readonly TransactionCollectionStatusService $collectionStatus,
        private readonly FactoryVisitWeightAggregator $weights,
    ) {}

    /**
     * @param  list<int>|null  $transactionIds  null = อนุมัติทั้งหมดที่ยัง pending
     * @return array{ok: bool, message: string, approved_count: int}
     */
    public function approve(FactoryVisit $visit, ?array $transactionIds, int $userId): array
    {
        if (! in_array($visit->status, [FactoryVisitStatus::PENDING_APPROVAL, FactoryVisitStatus::TARE_WEIGHED, FactoryVisitStatus::APPROVED], true)) {
            return ['ok' => false, 'message' => 'ยังไม่พร้อมอนุมัติ — ต้องชั่งรถเปล่าก่อน', 'approved_count' => 0];
        }

        if ($visit->net_weight_kg === null) {
            return ['ok' => false, 'message' => 'ยังไม่มีน้ำหนักสุทธิจากการชั่ง', 'approved_count' => 0];
        }

        $pending = $visit->visitTransactions()
            ->where('approval_status', FactoryVisitStatus::APPROVAL_PENDING)
            ->when($transactionIds !== null, fn ($q) => $q->whereIn('transaction_id', array_map('intval', $transactionIds)))
            ->get();

        if ($pending->isEmpty()) {
            return ['ok' => false, 'message' => 'ไม่มีรายการที่เลือกให้อนุมัติ', 'approved_count' => 0];
        }

        $approvedCount = 0;

        DB::transaction(function () use ($pending, $userId, $visit, &$approvedCount) {
            $now = now();

            foreach ($pending as $pivot) {
                /** @var FactoryVisitTransaction $pivot */
                $transaction = $pivot->transaction()->first();
                if (! $transaction) {
                    continue;
                }

                $result = $this->collectionStatus->completeAtFactory($transaction, $userId);
                if (($result['fnsuccess'] ?? 'false') !== 'true') {
                    throw new \RuntimeException($result['message'] ?? 'อนุมัติรายการไม่สำเร็จ');
                }

                $pivot->approval_status = FactoryVisitStatus::APPROVAL_APPROVED;
                $pivot->approved_by = $userId;
                $pivot->approved_at = $now;
                $pivot->save();
                $approvedCount++;
            }

            $visit->approved_by = $userId;
            $visit->approved_at = $now;
            $visit->update_by = $userId;

            $stillPending = $visit->visitTransactions()
                ->where('approval_status', FactoryVisitStatus::APPROVAL_PENDING)
                ->exists();

            if ($stillPending) {
                $visit->status = FactoryVisitStatus::APPROVED;
            } else {
                $visit->status = FactoryVisitStatus::CLOSED;
                $visit->closed_at = $now;
            }

            $this->weights->refreshVisitTotals($visit)->save();
        });

        AuditLogRecorder::recordWorkflow(
            'factory_visit_approve',
            'factory-visits.approve',
            $visit,
            ['approved_count' => $approvedCount],
        );

        return [
            'ok' => true,
            'message' => "อนุมัติสำเร็จ {$approvedCount} รายการ",
            'approved_count' => $approvedCount,
        ];
    }
}
