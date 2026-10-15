<?php

declare(strict_types=1);

namespace App\Actions;

use App\Http\Requests\StoreTransactionDetailRequest;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Services\TransactionEditHistoryService;

/**
 * @phpstan-type AddDetailResult array{
 *   detail: TransactionDtl,
 *   message: string
 * }
 */
final class AddTransactionDetail
{
    public function __construct(
        private readonly TransactionEditHistoryService $history,
    ) {}

    /**
     * @return AddDetailResult
     */
    public function handle(StoreTransactionDetailRequest $request, Transaction $transaction): array
    {
        $before = $this->history->sumDetailWeights($transaction);

        $detail = TransactionDtl::create([
            'transaction_id' => $transaction->id,
            'seq' => $transaction->details()->count() + 1,
            'waste_type_id' => $request->waste_type_id,
            'qr_id' => $request->qr_id,
            'tank_weight' => $request->tank_weight,
            'waste_weight' => $request->waste_weight,
            'tank_waste_weight' => $request->tank_weight + $request->waste_weight,
            'is_scan' => 'N',
            'update_by' => auth()->id(),
        ]);

        $transaction->unsetRelation('details');
        $after = $this->history->sumDetailWeights($transaction->fresh() ?? $transaction);
        $this->history->recordWeightEdit(
            $transaction,
            $before,
            $after,
            (int) auth()->id(),
        );

        return [
            'detail' => $detail,
            'message' => 'เพิ่มรายละเอียดเรียบร้อยแล้ว',
        ];
    }
}
