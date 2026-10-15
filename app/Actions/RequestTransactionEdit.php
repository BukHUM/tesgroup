<?php

declare(strict_types=1);

namespace App\Actions;

use App\Http\Requests\RequestTransactionEditRequest;
use App\Models\Transaction;
use App\Services\TransactionEditHistoryService;

/**
 * @phpstan-type RequestEditResult array{transaction: Transaction, message: string}
 */
final class RequestTransactionEdit
{
    public function __construct(
        private readonly TransactionEditHistoryService $history,
    ) {}

    /**
     * @return RequestEditResult
     */
    public function handle(RequestTransactionEditRequest $request, Transaction $transaction): array
    {
        $transaction->update([
            'request_edit_by' => auth()->id(),
            'note' => $request->reason,
        ]);

        $this->history->recordRequestEdit(
            $transaction,
            (string) $request->reason,
            (int) auth()->id(),
        );

        return [
            'transaction' => $transaction,
            'message' => 'ส่งคำขอแก้ไขข้อมูลเรียบร้อยแล้ว',
        ];
    }
}
