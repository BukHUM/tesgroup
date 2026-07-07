<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionRecurrenceSeries;
use App\Services\TransactionPersonnelService;
use App\Support\AuditLogRecorder;
use App\Support\TransactionEditEligibility;
use App\Support\TransactionPersonnelPayload;
use Illuminate\Support\Facades\DB;

class TransactionSeriesUpdateService
{
    public const SCOPES = ['single', 'this_and_following'];

    /** Fields synced to siblings when scope = this_and_following */
    public const BULK_SYNC_FIELDS = [
        'driver_id',
        'car_id',
        'time_in',
        'time_out',
    ];

    /**
     * @return array{
     *     scope: string,
     *     will_update_count: int,
     *     skipped_count: int,
     *     will_update: list<array{id: int, recurrence_index: int, doc_date: ?string}>,
     *     skipped: list<array{id: int, recurrence_index: int, reason: string}>
     * }
     */
    public function preview(Transaction $anchor, string $scope): array
    {
        $scope = $this->normalizeScope($scope, $anchor);
        $partition = TransactionEditEligibility::partitionSeriesTargets($anchor, $scope);

        return $this->formatPreview($scope, $partition['will_update'], $partition['skipped']);
    }

    /**
     * @param  array<string, mixed>  $fullPayload
     * @return array{updated_count: int, skipped_count: int, updated_ids: list<int>, skipped: list<array<string, mixed>>}
     */
    public function apply(Transaction $anchor, string $scope, array $fullPayload, int $userId): array
    {
        $scope = $this->normalizeScope($scope, $anchor);
        $partition = TransactionEditEligibility::partitionSeriesTargets($anchor, $scope);

        if ($partition['will_update'] === []) {
            return [
                'updated_count' => 0,
                'skipped_count' => count($partition['skipped']),
                'updated_ids' => [],
                'skipped' => $partition['skipped'],
            ];
        }

        $bulkPayload = $this->bulkPayloadFromFull($fullPayload, $userId);
        $updatedIds = [];
        $historySnapshots = [];

        DB::transaction(function () use ($partition, $anchor, $fullPayload, $bulkPayload, $userId, $scope, &$updatedIds, &$historySnapshots) {
            $history = app(TransactionEditHistoryService::class);

            foreach ($partition['will_update'] as $transaction) {
                $historySnapshots[(int) $transaction->id] = $history->captureState($transaction);

                $isAnchor = (int) $transaction->id === (int) $anchor->id;
                $payload = $isAnchor
                    ? array_merge($fullPayload, ['update_by' => $userId])
                    : array_merge($bulkPayload, ['update_by' => $userId]);

                if ($isAnchor && $scope === 'single' && $anchor->recurrence_series_id) {
                    $payload['recurrence_overridden'] = true;
                }

                $transaction->update($payload);
                $updatedIds[] = (int) $transaction->id;
            }
        });

        $personnel = app(TransactionPersonnelService::class);
        $personnelPayload = TransactionPersonnelPayload::fromArray($fullPayload);
        foreach ($updatedIds as $txId) {
            $personnel->persistPersonnel(
                $txId,
                $personnelPayload['driver_id'],
                $personnelPayload['workers'],
            );
        }

        $history = app(TransactionEditHistoryService::class);
        foreach ($updatedIds as $txId) {
            $before = $historySnapshots[$txId] ?? null;
            if ($before === null) {
                continue;
            }

            $fresh = Transaction::query()->find($txId);
            if ($fresh instanceof Transaction) {
                $history->recordChange($before, $fresh, $userId, $scope);
            }
        }

        if (count($updatedIds) > 1) {
            AuditLogRecorder::recordBulk(
                'transactions',
                'series_update',
                count($updatedIds),
                $updatedIds,
                $partition['skipped'],
            );
        }

        return [
            'updated_count' => count($updatedIds),
            'skipped_count' => count($partition['skipped']),
            'updated_ids' => $updatedIds,
            'skipped' => $partition['skipped'],
        ];
    }

    /**
     * @param  list<Transaction>  $targets
     * @return array{deleted_count: int, skipped_count: int, deleted_ids: list<int>, skipped: list<array<string, mixed>>}
     */
    public function deleteTargets(array $targets): array
    {
        $deletedIds = [];
        $skipped = [];
        $seriesIds = [];

        DB::transaction(function () use ($targets, &$deletedIds, &$skipped, &$seriesIds) {
            foreach ($targets as $transaction) {
                if ($transaction->recurrence_series_id) {
                    $seriesIds[$transaction->recurrence_series_id] = true;
                }

                if (TransactionEditEligibility::canDelete($transaction)) {
                    $transaction->delete();
                    $deletedIds[] = (int) $transaction->id;
                } else {
                    $skipped[] = [
                        'id' => (int) $transaction->id,
                        'recurrence_index' => (int) ($transaction->recurrence_index ?? 0),
                        'reason' => TransactionEditEligibility::lockReason($transaction) ?? 'ไม่สามารถลบได้',
                    ];
                }
            }

            foreach (array_keys($seriesIds) as $seriesId) {
                if (! Transaction::query()->where('recurrence_series_id', $seriesId)->exists()) {
                    TransactionRecurrenceSeries::query()->where('id', $seriesId)->delete();
                }
            }
        });

        if (count($deletedIds) > 1) {
            AuditLogRecorder::recordBulk(
                'transactions',
                'series_delete',
                count($deletedIds),
                $deletedIds,
                $skipped,
            );
        }

        return [
            'deleted_count' => count($deletedIds),
            'skipped_count' => count($skipped),
            'deleted_ids' => $deletedIds,
            'skipped' => $skipped,
        ];
    }

    private function normalizeScope(string $scope, Transaction $anchor): string
    {
        if (! in_array($scope, self::SCOPES, true)) {
            $scope = 'single';
        }

        if ($scope === 'this_and_following' && ! $anchor->recurrence_series_id) {
            return 'single';
        }

        return $scope;
    }

    /**
     * @param  array<string, mixed>  $fullPayload
     * @return array<string, mixed>
     */
    private function bulkPayloadFromFull(array $fullPayload, int $userId): array
    {
        $payload = [];
        foreach (self::BULK_SYNC_FIELDS as $field) {
            if (array_key_exists($field, $fullPayload)) {
                $payload[$field] = $fullPayload[$field];
            }
        }

        return $payload;
    }

    /**
     * @param  list<Transaction>  $willUpdate
     * @param  list<array<string, mixed>>  $skipped
     * @return array<string, mixed>
     */
    private function formatPreview(string $scope, array $willUpdate, array $skipped): array
    {
        return [
            'scope' => $scope,
            'will_update_count' => count($willUpdate),
            'skipped_count' => count($skipped),
            'will_update' => array_map(fn (Transaction $tx) => [
                'id' => (int) $tx->id,
                'recurrence_index' => (int) ($tx->recurrence_index ?? 0),
                'doc_date' => $tx->doc_date?->format('Y-m-d'),
            ], $willUpdate),
            'skipped' => $skipped,
        ];
    }
}
