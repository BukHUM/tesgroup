<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Car;
use Illuminate\Support\Collection;

/**
 * ชุดคนขับ+พนักงาน+รถ ต่อวัน — รายการแรกของวันกำหนดชุด รายการถัดไปต้องตรงกัน
 */
class TransactionDailyCrewService
{
    public function __construct(
        private readonly TransactionPersonnelService $personnel = new TransactionPersonnelService,
    ) {}

    /**
     * @return array{
     *   locked: true,
     *   source_transaction_id: int,
     *   driver_id: int,
     *   doc_date: string,
     *   car_id: ?int,
     *   car_no: ?string,
     *   workers: array<int, int>,
     *   worker_labels: array<int, string>
     * }|null
     */
    public function resolve(int $driverId, string $docDate, ?int $excludeTransactionId = null): ?array
    {
        if ($driverId <= 0 || trim($docDate) === '') {
            return null;
        }

        $baseQuery = fn () => Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $docDate)
            ->where('driver_id', $driverId);

        /** @var Transaction|null $anchor */
        $anchor = $baseQuery()
            ->orderBy('id')
            ->with(['transactionWorkers', 'car:id,car_no'])
            ->first();

        if ($anchor === null) {
            return null;
        }

        if ($excludeTransactionId !== null && $excludeTransactionId > 0 && (int) $anchor->id === $excludeTransactionId) {
            $othersExist = $baseQuery()
                ->where('id', '!=', $excludeTransactionId)
                ->exists();
            if (! $othersExist) {
                return null;
            }
        }

        $workers = [];
        for ($seq = 1; $seq <= 5; $seq++) {
            $workerId = $this->personnel->resolveWorkerId($anchor, $seq);
            if ($workerId !== null && $workerId > 0) {
                $workers[$seq] = $workerId;
            }
        }

        /** @var Transaction|null $carTransaction */
        $carTransaction = $baseQuery()
            ->where('car_id', '>', 0)
            ->orderBy('id')
            ->with('car:id,car_no')
            ->first();

        $carId = $carTransaction ? (int) $carTransaction->car_id : 0;
        $workerLabels = $this->workerLabels($workers);

        return [
            'locked' => true,
            'source_transaction_id' => (int) $anchor->id,
            'driver_id' => $driverId,
            'doc_date' => $docDate,
            'car_id' => $carId > 0 ? $carId : null,
            'car_no' => $carId > 0 ? ($carTransaction?->car?->car_no ?? null) : null,
            'workers' => $workers,
            'worker_labels' => $workerLabels,
        ];
    }

    /**
     * รถที่ถูกใช้ในรายการอื่นวันเดียวกัน (ไม่รวมรถของชุดคนขับเดียวกัน)
     *
     * @return list<int>
     */
    public function carIdsBlockedForDate(string $docDate, ?int $excludeTransactionId = null, ?int $forDriverId = null): array
    {
        if (trim($docDate) === '') {
            return [];
        }

        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $docDate)
            ->whereNotNull('car_id')
            ->where('car_id', '>', 0);

        if ($excludeTransactionId !== null && $excludeTransactionId > 0) {
            $query->where('id', '!=', $excludeTransactionId);
        }

        if ($forDriverId !== null && $forDriverId > 0) {
            $query->where('driver_id', '!=', $forDriverId);
        }

        return $query->pluck('car_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $workersBySeq
     * @return array<int, string>
     */
    private function workerLabels(array $workersBySeq): array
    {
        if ($workersBySeq === []) {
            return [];
        }

        $users = User::query()
            ->whereIn('id', array_values($workersBySeq))
            ->get(['id', 'full_name', 'uname'])
            ->keyBy('id');

        $labels = [];
        foreach ($workersBySeq as $seq => $userId) {
            $user = $users->get($userId);
            $labels[$seq] = $user?->full_name ?: ($user?->uname ?? (string) $userId);
        }

        return $labels;
    }

    /**
     * @param  array<int, int>  $expectedWorkers
     * @return list<int>
     */
    public function submittedWorkerIdsFromRequest(\Illuminate\Http\Request $request): array
    {
        $ids = [];
        foreach (range(1, 5) as $slot) {
            $id = (int) $request->input('worker_id'.$slot, 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * @param  array<int, int>  $expectedWorkers
     */
    public function workersMatch(array $expectedWorkers, array $submittedIds): bool
    {
        $expected = array_values($expectedWorkers);
        sort($expected);

        return $expected === $submittedIds;
    }
}
