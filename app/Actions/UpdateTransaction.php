<?php

declare(strict_types=1);

namespace App\Actions;

use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Hospital;
use App\Models\Transaction;
use App\Services\TransactionSeriesUpdateService;
use App\Services\TransactionTankService;
use App\Services\TransactionWriteGuard;
use App\Support\TransactionEditEligibility;
use App\Support\TransactionPersonnelPayload;
use Illuminate\Validation\ValidationException;

/**
 * One business write: update a scheduled collection transaction (single or series scope).
 *
 * @phpstan-type UpdateResult array{
 *   transaction: Transaction,
 *   updated_count: int,
 *   skipped_count: int,
 *   message: string
 * }
 */
final class UpdateTransaction
{
    public function __construct(
        private readonly TransactionWriteGuard $writeGuard,
        private readonly TransactionSeriesUpdateService $seriesUpdate,
        private readonly TransactionTankService $tankService,
    ) {}

    /**
     * @return UpdateResult
     */
    public function handle(UpdateTransactionRequest $request, Transaction $transaction): array
    {
        if (! TransactionEditEligibility::canEdit($transaction)) {
            throw ValidationException::withMessages([
                'edit' => TransactionEditEligibility::lockReason($transaction) ?? 'ไม่สามารถแก้ไขรายการนี้ได้',
            ]);
        }

        $this->writeGuard->assertRouteHospitalAndFactory(
            (int) $request->route_parent_zone_id,
            (int) $request->hospital_id,
            (int) $request->factory_id,
            (string) $request->input('delivery_mode', $transaction->delivery_mode) === 'via_transfer'
        );
        $this->writeGuard->assertHospitalAvailableForDates(
            (int) $request->hospital_id,
            [$request->date('doc_date')->toDateString()],
            (int) $transaction->id,
        );
        if ($request->filled('car_id') && (int) $request->car_id > 0) {
            $this->writeGuard->assertCarMatchesRoute((int) $request->route_parent_zone_id, (int) $request->car_id);
        }
        $this->writeGuard->assertDistinctWorkerSlots($request);
        $this->writeGuard->assertDailyCrewConsistency($request, (int) $transaction->id);
        $this->writeGuard->assertPersonnelAvailableForDates(
            $request,
            [$request->date('doc_date')->toDateString()],
            $this->excludeTransactionIdsForPersonnelCheck($request, $transaction),
        );
        $this->writeGuard->assertPersonnelOnRequestRoute($request);

        $scope = (string) $request->input('edit_scope', 'single');
        $payload = $this->writeGuard->transactionUpdatePayloadFromRequest($request, $transaction);
        $hospital = Hospital::query()
            ->select('id', 'collection_schedule_strict')
            ->findOrFail((int) $request->hospital_id);
        $this->writeGuard->syncHospitalCollectionScheduleStrictFromForm($request, $hospital);

        $result = $this->seriesUpdate->apply(
            $transaction,
            $scope,
            array_merge($payload, TransactionPersonnelPayload::fromRequest($request)),
            (int) auth()->id(),
        );

        $this->tankService->afterSave(
            $transaction->fresh(),
            null,
            (int) $request->waste_type_id,
        );

        if ($result['updated_count'] === 0) {
            throw ValidationException::withMessages([
                'edit_scope' => 'ไม่มีรายการที่แก้ไขได้ในขอบเขตที่เลือก',
            ]);
        }

        $message = $result['updated_count'] > 1
            ? "อัปเดต {$result['updated_count']} รายการในชุดล่วงหน้าเรียบร้อยแล้ว"
            : 'อัปเดตรายการเรียบร้อยแล้ว';

        if ($result['skipped_count'] > 0) {
            $message .= " (ข้าม {$result['skipped_count']} รายการที่แก้ไขไม่ได้)";
        }

        return [
            'transaction' => $transaction->fresh(),
            'updated_count' => (int) $result['updated_count'],
            'skipped_count' => (int) $result['skipped_count'],
            'message' => $message,
        ];
    }

    /**
     * @return list<int>
     */
    private function excludeTransactionIdsForPersonnelCheck(UpdateTransactionRequest $request, Transaction $transaction): array
    {
        $scope = (string) $request->input('edit_scope', 'single');
        if ($scope === 'this_and_following') {
            $partition = TransactionEditEligibility::partitionSeriesTargets($transaction, $scope);

            return array_map(fn (Transaction $tx) => (int) $tx->id, $partition['will_update']);
        }

        return [(int) $transaction->id];
    }
}
