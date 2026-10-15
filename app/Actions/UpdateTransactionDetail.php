<?php

declare(strict_types=1);

namespace App\Actions;

use App\Http\Requests\UpdateTransactionDetailRequest;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Services\TransactionEditHistoryService;

/**
 * @phpstan-type UpdateDetailResult array{
 *   detail: TransactionDtl,
 *   message: string
 * }
 */
final class UpdateTransactionDetail
{
    public function __construct(
        private readonly TransactionEditHistoryService $history,
    ) {}

    /**
     * @return UpdateDetailResult
     */
    public function handle(
        UpdateTransactionDetailRequest $request,
        Transaction $transaction,
        TransactionDtl $detail,
    ): array {
        $before = $this->history->sumDetailWeights($transaction);
        $oldWaste = round((float) $detail->waste_weight, 2);
        $oldTank = round((float) $detail->tank_weight, 2);
        $oldGross = round((float) $detail->tank_waste_weight, 2);

        $detail->update([
            'waste_type_id' => $request->waste_type_id,
            'qr_id' => $request->qr_id,
            'tank_weight' => $request->tank_weight,
            'waste_weight' => $request->waste_weight,
            'tank_waste_weight' => $request->tank_weight + $request->waste_weight,
            'is_scan' => $request->is_scan ?? 'N',
            'update_by' => auth()->id(),
        ]);

        $transaction->unsetRelation('details');
        $after = $this->history->sumDetailWeights($transaction->fresh() ?? $transaction);
        $newWaste = round((float) $request->waste_weight, 2);
        $newTank = round((float) $request->tank_weight, 2);
        $newGross = round($newTank + $newWaste, 2);
        $extra = [];
        if (abs($oldWaste - $newWaste) >= 0.001) {
            $extra[] = [
                'field' => 'detail_waste_'.$detail->id,
                'label' => 'น้ำหนักขยะ (รายการย่อย #'.($detail->seq ?? $detail->id).')',
                'from' => number_format($oldWaste, 2, '.', '').' กก.',
                'to' => number_format($newWaste, 2, '.', '').' กก.',
            ];
        }
        if (abs($oldTank - $newTank) >= 0.001) {
            $extra[] = [
                'field' => 'detail_tank_'.$detail->id,
                'label' => 'น้ำหนักถัง (รายการย่อย #'.($detail->seq ?? $detail->id).')',
                'from' => number_format($oldTank, 2, '.', '').' กก.',
                'to' => number_format($newTank, 2, '.', '').' กก.',
            ];
        }
        if ($extra === [] && abs($oldGross - $newGross) >= 0.001) {
            $extra[] = [
                'field' => 'detail_gross_'.$detail->id,
                'label' => 'น้ำหนักรวม (รายการย่อย #'.($detail->seq ?? $detail->id).')',
                'from' => number_format($oldGross, 2, '.', '').' กก.',
                'to' => number_format($newGross, 2, '.', '').' กก.',
            ];
        }

        $this->history->recordWeightEdit(
            $transaction,
            $before,
            $after,
            (int) auth()->id(),
            extraChanges: $extra,
        );

        return [
            'detail' => $detail,
            'message' => 'อัปเดตรายละเอียดเรียบร้อยแล้ว',
        ];
    }
}
