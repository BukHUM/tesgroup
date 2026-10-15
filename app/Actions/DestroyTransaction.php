<?php

declare(strict_types=1);

namespace App\Actions;

use App\Http\Requests\DeleteTransactionRequest;
use App\Models\Transaction;
use App\Services\TransactionSeriesUpdateService;
use App\Support\TransactionEditEligibility;
use Illuminate\Validation\ValidationException;

/**
 * One business write: delete a scheduled collection transaction (single or series scope).
 *
 * @phpstan-type DestroyResult array{
 *   deleted_count: int,
 *   skipped_count: int,
 *   message: string
 * }
 */
final class DestroyTransaction
{
    public function __construct(
        private readonly TransactionSeriesUpdateService $seriesUpdate,
    ) {}

    /**
     * @return DestroyResult
     */
    public function handle(DeleteTransactionRequest $request, Transaction $transaction): array
    {
        $scope = $this->normalizeDeleteScope(
            (string) $request->input('delete_scope', 'single'),
            $transaction,
        );

        if ($scope !== 'entire_series' && ! TransactionEditEligibility::canDelete($transaction)) {
            throw ValidationException::withMessages([
                'delete' => TransactionEditEligibility::lockReason($transaction) ?? 'ไม่สามารถลบรายการนี้ได้',
            ]);
        }

        $targets = TransactionEditEligibility::seriesCandidates($transaction, $scope);
        $result = $this->seriesUpdate->deleteTargets($targets);

        if ($result['deleted_count'] === 0) {
            throw ValidationException::withMessages([
                'delete_scope' => 'ไม่มีรายการที่ลบได้ในขอบเขตที่เลือก',
            ]);
        }

        $message = $result['deleted_count'] > 1
            ? "ลบ {$result['deleted_count']} รายการในชุดล่วงหน้าเรียบร้อยแล้ว"
            : 'ลบรายการเรียบร้อยแล้ว';

        if ($result['skipped_count'] > 0) {
            $message .= " (ข้าม {$result['skipped_count']} รายการที่ลบไม่ได้)";
        }

        return [
            'deleted_count' => (int) $result['deleted_count'],
            'skipped_count' => (int) $result['skipped_count'],
            'message' => $message,
        ];
    }

    private function normalizeDeleteScope(string $scope, Transaction $transaction): string
    {
        $validScopes = ['single', 'this_and_following', 'entire_series'];
        if (! in_array($scope, $validScopes, true)) {
            return 'single';
        }

        if (in_array($scope, ['this_and_following', 'entire_series'], true) && ! $transaction->recurrence_series_id) {
            return 'single';
        }

        return $scope;
    }
}
