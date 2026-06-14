<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TransactionBacklogReason;
use App\Support\TransactionRefNo;
use Carbon\Carbon;

/**
 * แจ้ง LINE เมื่อจัดการงานค้าง (ยกเลิก / รวม / เลื่อน)
 */
class BacklogResolutionLineNotifier
{
    public function __construct(
        private readonly LineCollectionNotificationService $lineCollection,
    ) {}

    /**
     * @return array{line_sent: bool, line_recipients: int, line_errors?: list<string>}
     */
    public function notify(
        Transaction $source,
        string $action,
        ?Transaction $target,
        ?Carbon $targetDocDate,
        User $resolver,
        string $reasonCode,
        ?string $reasonNote,
    ): array {
        $source->loadMissing('hospital');
        $hospital = $source->hospital;
        if (! $hospital instanceof Hospital) {
            return ['line_sent' => false, 'line_recipients' => 0];
        }

        $text = $this->buildMessage(
            $source,
            $hospital,
            $action,
            $target,
            $targetDocDate,
            $resolver,
            $reasonCode,
            $reasonNote,
        );

        return $this->lineCollection->notifyBacklogResolution($hospital, $source, $text);
    }

    private function buildMessage(
        Transaction $source,
        Hospital $hospital,
        string $action,
        ?Transaction $target,
        ?Carbon $targetDocDate,
        User $resolver,
        string $reasonCode,
        ?string $reasonNote,
    ): string {
        $ref = TransactionRefNo::display($source->ref_no, $source->id);
        $oldDate = $source->doc_date?->format('d/m/Y') ?? '-';
        $actionLabel = TransactionBacklogReason::actionLabel($action);
        $reasonLabel = TransactionBacklogReason::label($reasonCode);
        $resolverName = trim((string) ($resolver->full_name ?: $resolver->uname));

        $lines = [
            '[แจ้งจัดการงานเก็บขน]',
            'โรงพยาบาล: '.$hospital->hospital_name,
            'รายการ: '.$ref,
            'วันเดิม: '.$oldDate,
            'การดำเนินการ: '.$actionLabel,
        ];

        if ($targetDocDate) {
            $lines[] = 'วันใหม่: '.$targetDocDate->format('d/m/Y');
        }

        if ($target) {
            $lines[] = 'รวมเข้ารายการ: '.TransactionRefNo::display($target->ref_no, $target->id);
        }

        $lines[] = 'เหตุผล: '.$reasonLabel;
        if ($reasonNote !== null && trim($reasonNote) !== '') {
            $lines[] = 'หมายเหตu: '.trim($reasonNote);
        }

        $lines[] = 'แก้ไขโดย: '.$resolverName;

        return implode("\n", $lines);
    }
}
