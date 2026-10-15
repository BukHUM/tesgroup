<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Services\TransactionEditHistoryService;

/**
 * @phpstan-type DeleteDetailResult array{
 *   message: string
 * }
 */
final class DeleteTransactionDetail
{
    public function __construct(
        private readonly TransactionEditHistoryService $history,
    ) {}

    /**
     * @return DeleteDetailResult
     */
    public function handle(Transaction $transaction, TransactionDtl $detail): array
    {
        $before = $this->history->sumDetailWeights($transaction);

        $detail->update(['delete_at' => now()]);

        $transaction->unsetRelation('details');
        $after = $this->history->sumDetailWeights($transaction->fresh() ?? $transaction);
        $this->history->recordWeightEdit(
            $transaction,
            $before,
            $after,
            (int) auth()->id(),
            extraChanges: [[
                'field' => 'detail_delete_'.$detail->id,
                'label' => 'ลบรายละเอียด #'.($detail->seq ?? $detail->id),
                'from' => number_format((float) $detail->waste_weight, 2, '.', '').' กก.',
                'to' => '—',
            ]],
        );

        return [
            'message' => 'ลบรายละเอียดเรียบร้อยแล้ว',
        ];
    }
}
