<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\User;
use App\Support\LineCollectionFlexBuilder;
use App\Support\PortalUrl;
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

        $flex = $this->buildFlex(
            $source,
            $hospital,
            $action,
            $target,
            $targetDocDate,
            $resolver,
            $reasonCode,
            $reasonNote,
        );

        return $this->lineCollection->notifyBacklogResolution($hospital, $source, $flex);
    }

    /**
     * @return array{altText: string, contents: array<string, mixed>}
     */
    private function buildFlex(
        Transaction $source,
        Hospital $hospital,
        string $action,
        ?Transaction $target,
        ?Carbon $targetDocDate,
        User $resolver,
        string $reasonCode,
        ?string $reasonNote,
    ): array {
        $ref = TransactionRefNo::display($source->ref_no, $source->id);
        $oldDate = $source->doc_date?->format('d/m/Y') ?? '-';
        $actionLabel = TransactionBacklogReason::actionLabel($action);
        $reasonLabel = TransactionBacklogReason::label($reasonCode);
        $resolverName = trim((string) ($resolver->full_name ?: $resolver->uname));

        $rows = [
            ['label' => 'วันเดิม', 'value' => $oldDate],
            ['label' => 'การดำเนินการ', 'value' => $actionLabel],
        ];

        if ($targetDocDate) {
            $rows[] = ['label' => 'วันใหม่', 'value' => $targetDocDate->format('d/m/Y')];
        }

        if ($target) {
            $rows[] = [
                'label' => 'รวมเข้ารายการ',
                'value' => TransactionRefNo::display($target->ref_no, $target->id),
            ];
        }

        $rows[] = ['label' => 'เหตุผล', 'value' => $reasonLabel];
        if ($reasonNote !== null && trim($reasonNote) !== '') {
            $rows[] = ['label' => 'หมายเหตุ', 'value' => trim($reasonNote)];
        }
        $rows[] = ['label' => 'แก้ไขโดย', 'value' => $resolverName !== '' ? $resolverName : '-'];

        return LineCollectionFlexBuilder::backlogResolution(
            $hospital->hospital_name,
            $ref,
            $rows,
            PortalUrl::transaction((int) $source->id),
        );
    }
}
