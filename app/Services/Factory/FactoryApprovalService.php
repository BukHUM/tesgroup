<?php

namespace App\Services\Factory;

use App\Models\FactoryVisit;
use App\Models\FactoryVisitTransaction;
use App\Services\Mobile\MobileTransactionSignatureService;
use App\Services\TransactionCollectionStatusService;
use App\Services\Transfer\TransferHubService;
use App\Support\AuditLogRecorder;
use App\Support\FactoryVisitStatus;
use Illuminate\Support\Facades\DB;

class FactoryApprovalService
{
    public function __construct(
        private readonly TransactionCollectionStatusService $collectionStatus,
        private readonly FactoryVisitWeightAggregator $weights,
        private readonly MobileTransactionSignatureService $signatures,
    ) {}

    /**
     * @param  list<int>|null  $transactionIds  null = อนุมัติทั้งหมดที่ยัง pending
     * @return array{ok: bool, message: string, approved_count: int}
     */
    public function approve(
        FactoryVisit $visit,
        ?array $transactionIds,
        int $userId,
        ?string $signName = null,
        ?string $signImage = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $chkAddress = null,
    ): array {
        $signName = trim((string) ($signName ?? ''));
        $signImage = $this->normalizeSignImage((string) ($signImage ?? ''));
        if ($signName === '' || $signImage === '') {
            return [
                'ok' => false,
                'message' => 'กรุณาลงลายเซ็นและกรอกชื่อตัวบรรจงก่อนอนุมัติรับมอบ',
                'approved_count' => 0,
            ];
        }

        $hasPendingPivot = $visit->visitTransactions()
            ->where('approval_status', FactoryVisitStatus::APPROVAL_PENDING)
            ->exists();

        $approvableStatuses = [
            FactoryVisitStatus::PENDING_APPROVAL,
            FactoryVisitStatus::TARE_WEIGHED,
            FactoryVisitStatus::APPROVED,
        ];

        if (! in_array($visit->status, $approvableStatuses, true)
            && ! ($visit->status === FactoryVisitStatus::CLOSED && $hasPendingPivot)) {
            return ['ok' => false, 'message' => 'ยังไม่พร้อมอนุมัติ — ต้องชั่งรถเปล่าก่อน', 'approved_count' => 0];
        }

        if ($visit->net_weight_kg === null) {
            return ['ok' => false, 'message' => 'ยังไม่มีน้ำหนักสุทธิจากการชั่ง', 'approved_count' => 0];
        }

        $pending = $visit->visitTransactions()
            ->where('approval_status', FactoryVisitStatus::APPROVAL_PENDING)
            ->when($transactionIds !== null, fn ($q) => $q->whereIn('transaction_id', array_map('intval', $transactionIds)))
            ->with([
                'transaction.hospital',
                'transaction.factory',
                'transaction.driver',
                'transaction.details',
            ])
            ->get();

        if ($pending->isEmpty()) {
            return ['ok' => false, 'message' => 'ไม่มีรายการที่เลือกให้อนุมัติ', 'approved_count' => 0];
        }

        $transferShipment = $visit->linkedTransferShipment();

        $approvedCount = 0;
        /** @var list<\App\Models\Transaction> $approvedTransactions */
        $approvedTransactions = [];

        DB::transaction(function () use (
            $pending,
            $userId,
            $visit,
            $signName,
            $signImage,
            $latitude,
            $longitude,
            $chkAddress,
            $transferShipment,
            &$approvedCount,
            &$approvedTransactions,
        ) {
            $now = now();

            foreach ($pending as $pivot) {
                /** @var FactoryVisitTransaction $pivot */
                $transaction = $pivot->transaction;
                if ($transaction === null) {
                    continue;
                }

                $result = $this->collectionStatus->completeAtFactory(
                    $transaction,
                    $userId,
                    dispatchNotification: false,
                    fromTransferShipment: $transferShipment !== null,
                );
                if (($result['fnsuccess'] ?? 'false') !== 'true') {
                    throw new \RuntimeException($result['message'] ?? 'อนุมัติรายการไม่สำเร็จ');
                }

                $this->signatures->upsertSignature(
                    (int) $transaction->id,
                    'fac',
                    $signName,
                    $signImage,
                    $userId,
                    $latitude !== null ? (string) $latitude : null,
                    $longitude !== null ? (string) $longitude : null,
                    $chkAddress,
                );

                $pivot->approval_status = FactoryVisitStatus::APPROVAL_APPROVED;
                $pivot->approved_by = $userId;
                $pivot->approved_at = $now;
                $pivot->save();
                $approvedCount++;
                $approvedTransactions[] = $transaction;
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

            // รอบของเที่ยวส่งต่อปิดครบ → ปิดเที่ยว (น้ำหนักสุทธิ/ส่วนต่างเทียบ Manifest รวม)
            if ($transferShipment !== null && $visit->status === FactoryVisitStatus::CLOSED) {
                app(TransferHubService::class)->completeFromFactoryVisit($transferShipment, $visit, $userId);
            }
        });

        if ($approvedCount > 0) {
            $this->collectionStatus->notifyFactoryVisitBulkApproved($visit, $approvedCount);
        }

        $history = app(\App\Services\TransactionEditHistoryService::class);
        foreach ($approvedTransactions as $approvedTx) {
            $history->recordFactoryVisitApprove(
                $approvedTx,
                $userId,
                (int) $visit->id,
            );
        }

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

    private function normalizeSignImage(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,(.+)$/s', $raw, $matches) === 1) {
            return trim((string) $matches[1]);
        }

        return $raw;
    }

    /**
     * เปิดแก้ไขรายการที่อนุมัติแล้ว — ยกเลิก completed_at, คืนสถานะ pivot เป็น pending, เปิด visit ใหม่
     *
     * @return array{ok: bool, message: string, transaction_id: ?int}
     */
    public function reopenForEdit(FactoryVisit $visit, int $transactionId, int $userId): array
    {
        if ($visit->net_weight_kg === null) {
            return ['ok' => false, 'message' => 'ยังไม่มีน้ำหนักสุทธิจากการชั่ง — ไม่สามารถเปิดแก้ไขได้', 'transaction_id' => null];
        }

        /** @var FactoryVisitTransaction|null $pivot */
        $pivot = $visit->visitTransactions()
            ->where('transaction_id', $transactionId)
            ->first();

        if ($pivot === null) {
            return ['ok' => false, 'message' => 'รายการนี้ไม่อยู่ในรอบรับรถของวันนี้', 'transaction_id' => null];
        }

        if ($pivot->approval_status !== FactoryVisitStatus::APPROVAL_APPROVED) {
            return ['ok' => false, 'message' => 'เปิดแก้ไขได้เฉพาะรายการที่อนุมัติแล้ว', 'transaction_id' => null];
        }

        $transaction = $pivot->transaction()->first();
        if (! $transaction || (int) $transaction->inactive === 1) {
            return ['ok' => false, 'message' => 'ไม่พบรายการเก็บขน', 'transaction_id' => null];
        }

        if (! $transaction->completed_at) {
            return ['ok' => false, 'message' => 'รายการยังไม่ได้รับมอบที่ศูนย์กำจัด', 'transaction_id' => null];
        }

        DB::transaction(function () use ($pivot, $transaction, $visit, $userId) {
            $transaction->completed_at = null;
            $transaction->request_edit_by = null;
            $transaction->approve_edit_by = $userId;
            $transaction->edit_by = null;
            $transaction->update_by = $userId;
            $transaction->save();

            $pivot->approval_status = FactoryVisitStatus::APPROVAL_PENDING;
            $pivot->approved_by = null;
            $pivot->approved_at = null;
            $pivot->save();

            if ($visit->status === FactoryVisitStatus::CLOSED) {
                $visit->status = FactoryVisitStatus::APPROVED;
                $visit->closed_at = null;
            }

            $visit->update_by = $userId;
            $visit->save();

            $this->weights->refreshVisitTotals($visit)->save();
        });

        AuditLogRecorder::recordWorkflow(
            'factory_visit_reopen_for_edit',
            'factory-visits.reopen-for-edit',
            $visit,
            ['transaction_id' => $transactionId],
        );

        app(\App\Services\TransactionEditHistoryService::class)->recordFactoryReopenForEdit(
            $transaction,
            $userId,
            (int) $visit->id,
        );

        return [
            'ok' => true,
            'message' => 'เปิดแก้ไขรายการแล้ว — แก้ไขข้อมูลแล้วกลับมาอนุมัติอีกครั้ง',
            'transaction_id' => $transactionId,
        ];
    }
}
