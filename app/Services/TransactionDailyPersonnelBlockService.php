<?php

namespace App\Services;

use App\Models\Transaction;
use App\Support\TransactionRefNo;

/**
 * บุคลากรที่ถูกมอบหมายในรายการเก็บขนวันเดียวกัน — ห้ามเลือกซ้ำทั้งวัน (ขับหรือเก็บขน)
 */
class TransactionDailyPersonnelBlockService
{
    public function __construct(
        private readonly TransactionPersonnelService $personnel = new TransactionPersonnelService,
    ) {}

    /**
     * @param  list<int>  $excludeTransactionIds
     * @return list<int>
     */
    public function blockedUserIdsOnDate(string $docDate, array $excludeTransactionIds = []): array
    {
        return array_keys($this->assignmentMapOnDate($docDate, $excludeTransactionIds));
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

            $driverId = $this->personnel->resolveDriverId($transaction);
            if ($driverId !== null && $driverId > 0 && ! isset($map[$driverId])) {
                $map[$driverId] = $this->assignmentRow($txId, 'driver', $refDisplay);
            }

            for ($seq = 1; $seq <= 5; $seq++) {
                $workerId = $this->personnel->resolveWorkerId($transaction, $seq);
                if ($workerId === null || $workerId <= 0 || isset($map[$workerId])) {
                    continue;
                }

                $map[$workerId] = $this->assignmentRow($txId, 'worker', $refDisplay);
            }
        }

        return $map;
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
