<?php

namespace App\Support;

use App\Models\Transaction;

/**
 * Rules for editing / deleting transaction rows (including recurrence series).
 */
final class TransactionEditEligibility
{
    public static function isLocked(object $row): bool
    {
        if ((int) ($row->inactive ?? 0) === 1) {
            return true;
        }

        return TransactionListStatus::hasCompleted($row);
    }

    public static function lockReason(object $row): ?string
    {
        if ((int) ($row->inactive ?? 0) === 1) {
            return 'รายการถูกยกเลิกแล้ว';
        }

        if (TransactionListStatus::hasCompleted($row)) {
            return 'รายการเสร็จสิ้นแล้ว ไม่สามารถแก้ไขได้';
        }

        if (TransactionListStatus::hasOperationalActivity($row)) {
            if (empty($row->approve_edit_by)) {
                return 'รายการเริ่มดำเนินการแล้ว — ต้องขออนุมัติแก้ไขก่อน';
            }

            if (! empty($row->edit_by)) {
                return 'รายการนี้แก้ไขไปแล้วหลังอนุมัติ';
            }
        }

        return null;
    }

    public static function canEdit(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || self::isLocked($row)) {
            return false;
        }

        if (TransactionListStatus::hasOperationalActivity($row)) {
            return ! empty($row->approve_edit_by) && empty($row->edit_by);
        }

        return true;
    }

    public static function canDelete(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || self::isLocked($row)) {
            return false;
        }

        return ! TransactionListStatus::hasOperationalActivity($row);
    }

    public static function awaitingEditApproval(object $row): bool
    {
        return ! empty($row->request_edit_by) && empty($row->approve_edit_by);
    }

    public static function canRequestEditApproval(object $row, bool $isArchived = false): bool
    {
        if ($isArchived || self::isLocked($row)) {
            return false;
        }

        if (! TransactionListStatus::hasOperationalActivity($row)) {
            return false;
        }

        if (! empty($row->approve_edit_by) || ! empty($row->edit_by)) {
            return false;
        }

        return empty($row->request_edit_by);
    }

    /**
     * @return array{will_update: list<Transaction>, skipped: list<array{id: int, recurrence_index: int, reason: string}>}
     */
    public static function partitionSeriesTargets(Transaction $anchor, string $scope): array
    {
        $candidates = self::seriesCandidates($anchor, $scope);
        $willUpdate = [];
        $skipped = [];

        foreach ($candidates as $transaction) {
            if (self::canEdit($transaction)) {
                $willUpdate[] = $transaction;
            } else {
                $skipped[] = [
                    'id' => (int) $transaction->id,
                    'recurrence_index' => (int) ($transaction->recurrence_index ?? 0),
                    'reason' => self::lockReason($transaction) ?? 'ไม่สามารถแก้ไขได้',
                ];
            }
        }

        return [
            'will_update' => $willUpdate,
            'skipped' => $skipped,
        ];
    }

    /**
     * @return list<Transaction>
     */
    public static function seriesCandidates(Transaction $anchor, string $scope): array
    {
        if ($anchor->recurrence_series_id && in_array($scope, ['this_and_following', 'entire_series'], true)) {
            $query = Transaction::query()
                ->where('recurrence_series_id', $anchor->recurrence_series_id);

            if ($scope === 'this_and_following') {
                $query->where('recurrence_index', '>=', (int) $anchor->recurrence_index);
            }

            return $query->orderBy('recurrence_index')->get()->all();
        }

        return [$anchor];
    }

    public static function seriesSummary(?Transaction $transaction): ?array
    {
        if (! $transaction?->recurrence_series_id) {
            return null;
        }

        $seriesId = $transaction->recurrence_series_id;
        $total = Transaction::query()->where('recurrence_series_id', $seriesId)->count();
        $remaining = Transaction::query()
            ->where('recurrence_series_id', $seriesId)
            ->where('recurrence_index', '>=', (int) $transaction->recurrence_index)
            ->count();

        return [
            'series_id' => $seriesId,
            'index' => (int) $transaction->recurrence_index,
            'badge' => TransactionListStatus::seriesBadge($seriesId, (int) $transaction->recurrence_index),
            'total' => $total,
            'remaining_from_here' => $remaining,
        ];
    }
}
