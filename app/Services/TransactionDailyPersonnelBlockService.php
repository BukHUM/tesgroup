<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Support\SchemaCache;
use App\Support\TransactionRefNo;

/**
 * บุคลากรที่ถูกมอบหมายในรายการเก็บขนวันเดียวกัน — บล็อกข้ามทีม
 * พนักงานในทีมคนขับเดิมใช้ซ้ำได้แม้ต่างเที่ยว (ชุดทีม/รถล็อกที่ assertDailyCrewConsistency ตาม trip_no)
 */
class TransactionDailyPersonnelBlockService
{
    private static ?bool $supportsLegacyWorkerColumns = null;

    /** @var array<string, array<int, array{transaction_id: int, driver_id: int, role: string, role_label: string, ref_display: string}>> */
    private array $assignmentMapMemo = [];

    /**
     * @param  list<int>  $excludeTransactionIds
     * @return list<int>
     */
    public function blockedUserIdsOnDate(string $docDate, array $excludeTransactionIds = []): array
    {
        return array_map('intval', array_keys($this->assignmentMapOnDate($docDate, $excludeTransactionIds)));
    }

    /**
     * @param  list<int>  $excludeTransactionIds
     * @return array{
     *   user_id: int,
     *   transaction_id: int,
     *   driver_id: int,
     *   role: string,
     *   role_label: string,
     *   ref_display: string
     * }|null
     */
    public function findConflict(int $userId, string $docDate, array $excludeTransactionIds = []): ?array
    {
        if ($userId <= 0 || trim($docDate) === '') {
            return null;
        }

        $assignment = $this->assignmentMapOnDate($docDate, $excludeTransactionIds)[$userId] ?? null;

        if ($assignment === null) {
            return null;
        }

        return array_merge(['user_id' => $userId], $assignment);
    }

    /**
     * คนขับคนเดิม หรือพนักงานในทีมคนขับเดิม — ใช้ซ้ำในวันเดียวกันได้ (รวมต่างเที่ยว)
     *
     * @param  array{user_id?: int, transaction_id?: int, driver_id?: int, role?: string, role_label?: string, ref_display?: string}|null  $conflict
     */
    public function isReusableOnSameCrew(?array $conflict, int $currentDriverId, int $userId): bool
    {
        if ($conflict === null || $currentDriverId <= 0) {
            return false;
        }

        $role = (string) ($conflict['role'] ?? '');
        $conflictDriverId = (int) ($conflict['driver_id'] ?? 0);

        if ($userId === $currentDriverId && $role === 'driver') {
            return true;
        }

        if ($role === 'worker' && $conflictDriverId === $currentDriverId) {
            return true;
        }

        return false;
    }

    /**
     * @param  list<int>  $excludeTransactionIds
     * @return array<int, array{transaction_id: int, driver_id: int, role: string, role_label: string, ref_display: string}>
     */
    public function assignmentMapOnDate(string $docDate, array $excludeTransactionIds = []): array
    {
        if (trim($docDate) === '') {
            return [];
        }

        $excludeTransactionIds = array_values(array_filter(
            array_map('intval', $excludeTransactionIds),
            fn (int $id) => $id > 0,
        ));

        $memoKey = $docDate.'|'.implode(',', $excludeTransactionIds);
        if (isset($this->assignmentMapMemo[$memoKey])) {
            return $this->assignmentMapMemo[$memoKey];
        }

        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $docDate)
            ->with([
                'transactionWorkers' => fn ($q) => $q->where('inactive', 0),
            ]);

        if ($excludeTransactionIds !== []) {
            $query->whereNotIn('id', $excludeTransactionIds);
        }

        $map = [];

        foreach ($query->get() as $transaction) {
            $refDisplay = TransactionRefNo::display($transaction->ref_no, (int) $transaction->id);
            $txId = (int) $transaction->id;
            $driverId = $this->resolveTransactionDriverId($transaction);

            $this->appendJunctionAssignments($transaction, $map, $txId, $driverId, $refDisplay);
            $this->appendLegacyAssignments($transaction, $map, $txId, $driverId, $refDisplay);
        }

        return $this->assignmentMapMemo[$memoKey] = $map;
    }

    /**
     * @param  array<int, array{transaction_id: int, driver_id: int, role: string, role_label: string, ref_display: string}>  $map
     */
    private function appendJunctionAssignments(
        Transaction $transaction,
        array &$map,
        int $txId,
        int $driverId,
        string $refDisplay,
    ): void {
        foreach ($transaction->transactionWorkers as $worker) {
            if ((int) $worker->inactive !== 0) {
                continue;
            }

            $userId = (int) $worker->user_id;
            if ($userId <= 0 || isset($map[$userId])) {
                continue;
            }

            $role = $worker->role === TransactionWorker::ROLE_DRIVER ? 'driver' : 'worker';
            $map[$userId] = $this->assignmentRow($txId, $driverId, $role, $refDisplay);
        }
    }

    /**
     * @param  array<int, array{transaction_id: int, driver_id: int, role: string, role_label: string, ref_display: string}>  $map
     */
    private function appendLegacyAssignments(
        Transaction $transaction,
        array &$map,
        int $txId,
        int $driverId,
        string $refDisplay,
    ): void {
        $hasJunctionDriver = $transaction->transactionWorkers->contains(
            fn (TransactionWorker $worker) => (int) $worker->inactive === 0
                && $worker->role === TransactionWorker::ROLE_DRIVER
                && (int) $worker->seq === 1
        );

        if (! $hasJunctionDriver) {
            $legacyDriverId = (int) ($transaction->driver_id ?? 0);
            if ($legacyDriverId > 0 && ! isset($map[$legacyDriverId])) {
                $map[$legacyDriverId] = $this->assignmentRow($txId, $driverId, 'driver', $refDisplay);
            }
        }

        if (! $this->supportsLegacyWorkerColumns()) {
            return;
        }

        $junctionWorkerSeqs = $transaction->transactionWorkers
            ->where('inactive', 0)
            ->where('role', TransactionWorker::ROLE_WORKER)
            ->pluck('seq')
            ->map(fn ($seq) => (int) $seq)
            ->all();

        for ($seq = 1; $seq <= 5; $seq++) {
            if (in_array($seq, $junctionWorkerSeqs, true)) {
                continue;
            }

            $workerId = (int) ($transaction->{'worker_id'.$seq} ?? 0);
            if ($workerId > 0 && ! isset($map[$workerId])) {
                $map[$workerId] = $this->assignmentRow($txId, $driverId, 'worker', $refDisplay);
            }
        }
    }

    private function resolveTransactionDriverId(Transaction $transaction): int
    {
        $fromColumn = (int) ($transaction->driver_id ?? 0);
        if ($fromColumn > 0) {
            return $fromColumn;
        }

        $junctionDriver = $transaction->transactionWorkers->first(
            fn (TransactionWorker $worker) => (int) $worker->inactive === 0
                && $worker->role === TransactionWorker::ROLE_DRIVER
                && (int) $worker->seq === 1
        );

        return $junctionDriver ? (int) $junctionDriver->user_id : 0;
    }

    private function supportsLegacyWorkerColumns(): bool
    {
        return self::$supportsLegacyWorkerColumns ??= SchemaCache::hasColumn('tb_transaction', 'worker_id1');
    }

    /**
     * @return array{transaction_id: int, driver_id: int, role: string, role_label: string, ref_display: string}
     */
    private function assignmentRow(int $transactionId, int $driverId, string $role, string $refDisplay): array
    {
        return [
            'transaction_id' => $transactionId,
            'driver_id' => $driverId,
            'role' => $role,
            'role_label' => $role === 'driver' ? 'คนขับรถ' : 'พนักงานเก็บขน',
            'ref_display' => $refDisplay,
        ];
    }
}
