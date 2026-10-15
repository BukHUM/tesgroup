<?php

declare(strict_types=1);

namespace App\Actions;

use App\Http\Requests\ApproveTransactionEditRequest;
use App\Models\Transaction;
use App\Services\TransactionEditHistoryService;

/**
 * @phpstan-type ApproveEditResult array{transaction: Transaction, message: string}
 */
final class ApproveTransactionEdit
{
    public function __construct(
        private readonly TransactionEditHistoryService $history,
    ) {}

    /**
     * @return ApproveEditResult
     */
    public function handle(ApproveTransactionEditRequest $request, Transaction $transaction): array
    {
        $transaction->update([
            'approve_edit_by' => auth()->id(),
            'note' => $request->approve_note ?? $transaction->note,
        ]);

        $this->history->recordApproveEdit(
            $transaction,
            (int) auth()->id(),
            $request->approve_note,
        );

        return [
            'transaction' => $transaction,
            'message' => 'อนุมัติการแก้ไขข้อมูลเรียบร้อยแล้ว',
        ];
    }
}
