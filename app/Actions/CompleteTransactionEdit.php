<?php

declare(strict_types=1);

namespace App\Actions;

use App\Http\Requests\CompleteTransactionEditRequest;
use App\Models\Transaction;
use App\Services\TransactionEditHistoryService;
use App\Services\TransactionPersonnelService;
use App\Services\TransactionTankService;
use App\Services\TransactionWriteGuard;
use App\Support\TransactionPersonnelPayload;

/**
 * @phpstan-type CompleteEditResult array{transaction: Transaction, message: string}
 */
final class CompleteTransactionEdit
{
    public function __construct(
        private readonly TransactionWriteGuard $writeGuard,
        private readonly TransactionEditHistoryService $history,
        private readonly TransactionTankService $tankService,
        private readonly TransactionPersonnelService $personnelService,
    ) {}

    /**
     * @return CompleteEditResult
     */
    public function handle(CompleteTransactionEditRequest $request, Transaction $transaction): array
    {
        $this->writeGuard->assertRouteHospitalAndFactory(
            (int) $request->route_parent_zone_id,
            (int) $request->hospital_id,
            (int) $request->factory_id,
            (string) $request->input('delivery_mode', $transaction->delivery_mode) === 'via_transfer'
        );
        $this->writeGuard->assertDailyCrewConsistency($request, (int) $transaction->id);

        $beforeState = $this->history->captureState($transaction);

        $transaction->update(array_merge(
            $this->writeGuard->transactionUpdatePayloadFromRequest($request, $transaction),
            [
                'edit_by' => auth()->id(),
                'update_by' => auth()->id(),
            ],
        ));

        $fresh = $transaction->fresh();
        $this->tankService->afterSave(
            $fresh,
            null,
            (int) $request->waste_type_id,
        );
        $this->personnelService->afterSave($fresh, TransactionPersonnelPayload::fromRequest($request));

        $this->history->recordChange(
            $beforeState,
            $fresh,
            (int) auth()->id(),
            'single',
        );

        return [
            'transaction' => $fresh,
            'message' => 'แก้ไขข้อมูลเรียบร้อยแล้ว',
        ];
    }
}
