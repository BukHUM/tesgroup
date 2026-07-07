<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Support\TransactionRefNo;
use Illuminate\Support\Facades\Schema;

/**
 * บุคลากรที่ถูกมอบหมายในรายการเก็บขนวันเดียวกัน — ห้ามเลือกซ้ำทั้งวัน (ขับหรือเก็บขน)
 */
class TransactionDailyPersonnelBlockService
{
    private static ?bool $supportsLegacyWorkerColumns = null;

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
     * @param  list<int>  $excludeTransactionIds
     * @return array<int, array{transaction_id: int, role: string, role_label: string, ref_display: string}>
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

            $this->appendJunctionAssignments($transaction, $map, $txId, $refDisplay);
            $this->appendLegacyAssignments($transaction, $map, $txId, $refDisplay);
        }

        return $map;
    }

    /**
     * @param  array<int, array{transaction_id: int, role: string, role_label: string, ref_display: string}>  $map
     */
    private function appendJunctionAssignments(Transaction $transaction, array &$map, int $txId, string $refDisplay): void
    {
        foreach ($transaction->transactionWorkers as $worker) {
            if ((int) $worker->inactive !== 0) {
                continue;
            }

            $userId = (int) $worker->user_id;
            if ($userId <= 0 || isset($map[$userId])) {
                continue;
            }

            $role = $worker->role === TransactionWorker::ROLE_DRIVER ? 'driver' : 'worker';
            $map[$userId] = $this->assignmentRow($txId, $role, $refDisplay);
        }
    }

    /**
     * @param  array<int, array{transaction_id: int, role: string, role_label: string, ref_display: string}>  $map
     */
    private function appendLegacyAssignments(Transaction $transaction, array &$map, int $txId, string $refDisplay): void
    {
        $hasJunctionDriver = $transaction->transactionWorkers->contains(
            fn (TransactionWorker $worker) => (int) $worker->inactive === 0
                && $worker->role === TransactionWorker::ROLE_DRIVER
                && (int) $worker->seq === 1
        );

        if (! $hasJunctionDriver) {
            $driverId = (int) ($transaction->driver_id ?? 0);
            if ($driverId > 0 && ! isset($map[$driverId])) {
                $map[$driverId] = $this->assignmentRow($txId, 'driver', $refDisplay);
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
                $map[$workerId] = $this->assignmentRow($txId, 'worker', $refDisplay);
            }
        }
    }

    private function supportsLegacyWorkerColumns(): bool
    {
        return self::$supportsLegacyWorkerColumns ??= Schema::hasColumn('tb_transaction', 'worker_id1');
    }

    /**
     * @return array{transaction_id: int, role: string, role_label: string, ref_display: string}
     */
    private function assignmentRow(int $transactionId, string $role, string $refDisplay): array
    {
        return [
            'transaction_id' => $transactionId,
            'role' => $role,
            'role_label' => $role === 'driver' ? 'คนขับรถ' : 'พนักงานเก็บขน',
            'ref_display' => $refDisplay,
        ];
    }
}
