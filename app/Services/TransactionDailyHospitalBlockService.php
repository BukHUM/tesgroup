<?php

namespace App\Services;

use App\Models\Transaction;

/**
 * โรงพยาบาลที่มีรายการเก็บขน active ในวันเดียวกัน — ห้ามสร้างซ้ำ
 */
class TransactionDailyHospitalBlockService
{
    /**
     * @return list<int>
     */
    public function hospitalIdsWithActiveJobOnDate(string $docDate, ?int $excludeTransactionId = null): array
    {
        if (trim($docDate) === '') {
            return [];
        }

        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $docDate)
            ->whereNotNull('hospital_id')
            ->where('hospital_id', '>', 0);

        if ($excludeTransactionId !== null && $excludeTransactionId > 0) {
            $query->where('id', '!=', $excludeTransactionId);
        }

        return $query->pluck('hospital_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function hospitalHasActiveJobOnDate(int $hospitalId, string $docDate, ?int $excludeTransactionId = null): bool
    {
        if ($hospitalId <= 0 || trim($docDate) === '') {
            return false;
        }

        return in_array(
            $hospitalId,
            $this->hospitalIdsWithActiveJobOnDate($docDate, $excludeTransactionId),
            true
        );
    }
}
