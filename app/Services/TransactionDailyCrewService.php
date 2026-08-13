<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * ชุดคนขับ+พนักงาน+รถ ต่อเที่ยวในวันเดียวกัน — รายการแรกของเที่ยวกำหนดชุด
 */
class TransactionDailyCrewService
{
    public function __construct(
        private readonly TransactionPersonnelService $personnel = new TransactionPersonnelService,
    ) {}

    /**
     * @return array{
     *   locked: true,
     *   trip_no: int,
     *   source_transaction_id: int,
     *   driver_id: int,
     *   doc_date: string,
     *   car_id: ?int,
     *   car_no: ?string,
     *   workers: array<int, int>,
     *   worker_labels: array<int, string>
     * }|null
     */
    public function resolve(
        int $driverId,
        string $docDate,
        ?int $excludeTransactionId = null,
        int $tripNo = Transaction::TRIP_NO_MIN,
    ): ?array {
        if ($driverId <= 0 || trim($docDate) === '') {
            return null;
        }

        $tripNo = Transaction::normalizeTripNo($tripNo);

        $baseQuery = fn () => $this->driverDateTripQuery($driverId, $docDate, $tripNo);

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
            'trip_no' => $tripNo,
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
     * เที่ยวอื่นของคนขับในวันเดียวกัน (สำหรับ hint บนฟอร์ม)
     *
     * @return list<array{
     *   trip_no: int,
     *   car_id: ?int,
     *   car_no: ?string,
     *   workers: array<int, int>,
     *   worker_labels: array<int, string>,
     *   source_transaction_id: int
     * }>
     */
    public function otherTripsForDriverDate(
        int $driverId,
        string $docDate,
        int $currentTripNo,
        ?int $excludeTransactionId = null,
    ): array {
        if ($driverId <= 0 || trim($docDate) === '' || ! Transaction::hasTripNoColumn()) {
            return [];
        }

        $currentTripNo = Transaction::normalizeTripNo($currentTripNo);

        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $docDate)
            ->where('driver_id', $driverId)
            ->where('trip_no', '!=', $currentTripNo)
            ->orderBy('trip_no')
            ->orderBy('id')
            ->with(['transactionWorkers', 'car:id,car_no']);

        if ($excludeTransactionId !== null && $excludeTransactionId > 0) {
            $query->where('id', '!=', $excludeTransactionId);
        }

        $seen = [];
        $trips = [];
        foreach ($query->get() as $transaction) {
            $tripNo = $transaction->resolvedTripNo();
            if (isset($seen[$tripNo])) {
                continue;
            }
            $seen[$tripNo] = true;

            $workers = [];
            for ($seq = 1; $seq <= 5; $seq++) {
                $workerId = $this->personnel->resolveWorkerId($transaction, $seq);
                if ($workerId !== null && $workerId > 0) {
                    $workers[$seq] = $workerId;
                }
            }

            $carId = (int) ($transaction->car_id ?? 0);
            $trips[] = [
                'trip_no' => $tripNo,
                'car_id' => $carId > 0 ? $carId : null,
                'car_no' => $carId > 0 ? ($transaction->car?->car_no ?? null) : null,
                'workers' => $workers,
                'worker_labels' => $this->workerLabels($workers),
                'source_transaction_id' => (int) $transaction->id,
            ];
        }

        return $trips;
    }

    /**
     * รถที่ถูกใช้ในรายการอื่นวันเดียวกัน (ไม่รวมรถของคนขับคนเดียวกัน)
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
     * @return list<int>
     */
    public function submittedWorkerIdsFromRequest(Request $request): array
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
     * @param  list<int>  $submittedIds
     */
    public function workersMatch(array $expectedWorkers, array $submittedIds): bool
    {
        $expected = array_values($expectedWorkers);
        sort($expected);

        return $expected === $submittedIds;
    }

    private function driverDateTripQuery(int $driverId, string $docDate, int $tripNo): Builder
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $docDate)
            ->where('driver_id', $driverId);

        if (Transaction::hasTripNoColumn()) {
            $query->where('trip_no', $tripNo);
        }

        return $query;
    }
}
