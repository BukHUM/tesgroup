<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

/**
 * นิยามงานค้าง / เงื่อนไข resolve — docs/PLAN_BACKLOG_RESOLUTION.md
 */
final class TransactionBacklogScope
{
    public const MAX_BATCH = 500;

    /** @var list<string> */
    public const RESOLVE_ACTIONS = [
        'cancel',
        'merge_to_today',
        'merge_to_date',
    ];

    public static function isValidAction(string $action): bool
    {
        return in_array($action, self::RESOLVE_ACTIONS, true);
    }

    public static function applyOpenBacklogConstraints(Builder $query, string $alias = 'tb_transaction'): Builder
    {
        return $query
            ->where("{$alias}.inactive", 0)
            ->whereNull("{$alias}.completed_at")
            ->whereNull("{$alias}.backlog_resolved_at");
    }

    /**
     * งานค้างสำหรับ gate — doc_date ก่อนวันนี้ ยังไม่ปิดและยังไม่ resolve
     */
    public static function applyPastBacklogConstraints(Builder $query, string $today, string $alias = 'a'): Builder
    {
        self::applyOpenBacklogConstraints($query, $alias);

        return $query
            ->where("{$alias}.hospital_id", '>', 0)
            ->whereDate("{$alias}.doc_date", '<', $today);
    }

    public static function isPastBacklogRow(object $row, ?string $today = null): bool
    {
        $today = $today ?? now()->format('Y-m-d');

        if ((int) ($row->inactive ?? 0) === 1) {
            return false;
        }

        if (TransactionListStatus::hasCompleted($row)) {
            return false;
        }

        if (! empty($row->backlog_resolved_at)) {
            return false;
        }

        $docDate = substr((string) ($row->doc_date ?? ''), 0, 10);

        return $docDate !== '' && $docDate < $today;
    }

    public static function canResolve(object $row, ?string $today = null, bool $allowInProgressCancel = false): bool
    {
        if (! self::isPastBacklogRow($row, $today)) {
            return false;
        }

        if (TransactionListStatus::hasOperationalActivity($row) && ! $allowInProgressCancel) {
            return false;
        }

        return true;
    }

    public static function skipReason(object $row, ?string $today = null, bool $allowInProgressCancel = false): ?string
    {
        if ((int) ($row->inactive ?? 0) === 1) {
            return 'รายการถูกยกเลิกแล้ว';
        }

        if (TransactionListStatus::hasCompleted($row)) {
            return 'รายการเสร็จสิ้นแล้ว';
        }

        if (! empty($row->backlog_resolved_at)) {
            return 'จัดการงานค้างแล้ว';
        }

        $docDate = substr((string) ($row->doc_date ?? ''), 0, 10);
        $today = $today ?? now()->format('Y-m-d');
        if ($docDate === '' || $docDate >= $today) {
            return 'ไม่ใช่งานค้างจากวันก่อนหน้า';
        }

        if (TransactionListStatus::hasOperationalActivity($row) && ! $allowInProgressCancel) {
            return 'รายการเริ่มดำเนินการแล้ว — ยกเลิกได้เฉพาะ Super Admin (รวม/เลื่อนวันทำไม่ได้)';
        }

        return null;
    }
}
