<?php

namespace App\Services\Transaction;

use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * ตรวจว่าคนขับ / พนักงาน / รถ ว่างในวัน doc_date หรือไม่ (ห้ามซ้ำข้ามทีม)
 *
 * ทีม = trip key (doc_date, car_id, factory_id, route_parent_zone_id)
 * ทีมเดียวกันเก็บหลายโรงพยาบาลได้
 */
class TransactionPersonnelAvailabilityService
{
    public function tripKey(string $docDate, int $carId, int $factoryId, int $routeParentZoneId): string
    {
        return $docDate.'|'.$carId.'|'.$factoryId.'|'.$routeParentZoneId;
    }

    public function isTripContextComplete(int $factoryId, int $routeParentZoneId): bool
    {
        return $factoryId > 0 && $routeParentZoneId > 0;
    }

    /**
     * @param  list<int>  $excludeTransactionIds
     * @return array{
     *   busy_user_ids: list<int>,
     *   busy_car_ids: list<int>,
     *   team_user_ids: list<int>,
     *   team_car_ids: list<int>,
     *   conflicts: list<array<string, mixed>>
     * }
     */
    public function availability(
        string $docDate,
        int $routeParentZoneId,
        int $factoryId,
        int $carId,
        array $excludeTransactionIds = [],
    ): array {
        if ($docDate === '') {
            return [
                'busy_user_ids' => [],
                'busy_car_ids' => [],
                'team_user_ids' => [],
                'team_car_ids' => [],
                'conflicts' => [],
            ];
        }

        $contextTripKey = $this->isTripContextComplete($factoryId, $routeParentZoneId)
            ? $this->tripKey($docDate, $carId, $factoryId, $routeParentZoneId)
            : null;

        $excludeTransactionIds = array_values(array_filter(array_map('intval', $excludeTransactionIds), fn ($id) => $id > 0));

        $allTransactions = $this->activeTransactionsForDate($docDate, []);
        $excludeSet = array_flip($excludeTransactionIds);

        $teamUsers = [];
        $teamCars = [];
        if ($contextTripKey !== null) {
            foreach ($allTransactions as $transaction) {
                $txTripKey = $this->tripKey(
                    $docDate,
                    (int) ($transaction->car_id ?? 0),
                    (int) ($transaction->factory_id ?? 0),
                    (int) ($transaction->route_parent_zone_id ?? 0),
                );
                if ($txTripKey !== $contextTripKey) {
                    continue;
                }

                $driverId = (int) ($transaction->driver_id ?? 0);
                if ($driverId > 0) {
                    $teamUsers[] = $driverId;
                }

                foreach ($this->workerUserIdsForTransaction($transaction) as $workerId) {
                    $teamUsers[] = $workerId;
                }

                $txCarId = (int) ($transaction->car_id ?? 0);
                if ($txCarId > 0) {
                    $teamCars[] = $txCarId;
                }
            }
        }

        $busyUsers = [];
        $busyCars = [];
        $conflicts = [];

        foreach ($allTransactions as $transaction) {
            if (isset($excludeSet[(int) $transaction->id])) {
                continue;
            }

            $txTripKey = $this->tripKey(
                $docDate,
                (int) ($transaction->car_id ?? 0),
                (int) ($transaction->factory_id ?? 0),
                (int) ($transaction->route_parent_zone_id ?? 0),
            );

            if ($contextTripKey !== null && $txTripKey === $contextTripKey) {
                continue;
            }

            $hospitalLabel = $transaction->hospital?->hospital_name ?? '—';
            $txRef = '#'.$transaction->id;

            $driverId = (int) ($transaction->driver_id ?? 0);
            if ($driverId > 0) {
                $this->markBusyUser($busyUsers, $conflicts, $driverId, 'driver', $transaction->id, $txRef, $hospitalLabel);
            }

            foreach ($this->workerUserIdsForTransaction($transaction) as $workerId) {
                $this->markBusyUser($busyUsers, $conflicts, $workerId, 'worker', $transaction->id, $txRef, $hospitalLabel);
            }

            $txCarId = (int) ($transaction->car_id ?? 0);
            if ($txCarId > 0 && ! in_array($txCarId, $busyCars, true)) {
                $busyCars[] = $txCarId;
                $conflicts[] = [
                    'type' => 'car',
                    'id' => $txCarId,
                    'transaction_id' => (int) $transaction->id,
                    'transaction_ref' => $txRef,
                    'hospital_name' => $hospitalLabel,
                ];
            }
        }

        sort($busyUsers);
        sort($busyCars);
        $teamUsers = array_values(array_unique(array_filter($teamUsers, fn ($id) => $id > 0)));
        $teamCars = array_values(array_unique(array_filter($teamCars, fn ($id) => $id > 0)));
        sort($teamUsers);
        sort($teamCars);

        return [
            'busy_user_ids' => $busyUsers,
            'busy_car_ids' => $busyCars,
            'team_user_ids' => $teamUsers,
            'team_car_ids' => $teamCars,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * @param  array<int, int>  $workersBySeq  seq => user_id
     * @param  list<int>  $excludeTransactionIds
     */
    public function assertAvailable(
        string $docDate,
        int $routeParentZoneId,
        int $factoryId,
        int $carId,
        int $driverId,
        array $workersBySeq,
        array $excludeTransactionIds = [],
    ): void {
        if (! $this->isTripContextComplete($factoryId, $routeParentZoneId)) {
            return;
        }

        $snapshot = $this->availability($docDate, $routeParentZoneId, $factoryId, $carId, $excludeTransactionIds);
        $busyUsers = array_flip($snapshot['busy_user_ids']);
        $busyCars = array_flip($snapshot['busy_car_ids']);

        if ($driverId > 0 && isset($busyUsers[$driverId])) {
            $this->throwConflict('driver_id', $driverId, $snapshot['conflicts'], 'driver');
        }

        foreach ($workersBySeq as $seq => $workerId) {
            $workerId = (int) $workerId;
            if ($workerId > 0 && isset($busyUsers[$workerId])) {
                $this->throwConflict('worker_id'.$seq, $workerId, $snapshot['conflicts'], 'worker');
            }
        }

        if ($carId > 0 && isset($busyCars[$carId])) {
            $this->throwConflict('car_id', $carId, $snapshot['conflicts'], 'car');
        }
    }

    /**
     * @param  list<int>  $excludeTransactionIds
     * @return list<Transaction>
     */
    private function activeTransactionsForDate(string $docDate, array $excludeTransactionIds): array
    {
        $query = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $docDate)
            ->whereNull('merged_into_transaction_id');

        if ($excludeTransactionIds !== []) {
            $query->whereNotIn('id', $excludeTransactionIds);
        }

        return $query
            ->with([
                'hospital:id,hospital_name',
                'transactionWorkers' => fn ($q) => $q->where('inactive', 0),
            ])
            ->get(['id', 'driver_id', 'car_id', 'factory_id', 'route_parent_zone_id', 'hospital_id'])
            ->all();
    }

    /**
     * @return list<int>
     */
    private function workerUserIdsForTransaction(Transaction $transaction): array
    {
        $ids = [];

        if ($transaction->relationLoaded('transactionWorkers')) {
            foreach ($transaction->transactionWorkers as $row) {
                if ($row->role === TransactionWorker::ROLE_WORKER && (int) $row->inactive === 0) {
                    $uid = (int) $row->user_id;
                    if ($uid > 0) {
                        $ids[] = $uid;
                    }
                }
            }
        } elseif (Schema::hasTable('tb_transaction_worker')) {
            $ids = TransactionWorker::query()
                ->where('transaction_id', (int) $transaction->id)
                ->where('inactive', 0)
                ->where('role', TransactionWorker::ROLE_WORKER)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<int>  $busyUsers
     * @param  list<array<string, mixed>>  $conflicts
     */
    private function markBusyUser(array &$busyUsers, array &$conflicts, int $userId, string $type, int $transactionId, string $txRef, string $hospitalLabel): void
    {
        if (! in_array($userId, $busyUsers, true)) {
            $busyUsers[] = $userId;
        }

        $conflicts[] = [
            'type' => $type,
            'id' => $userId,
            'transaction_id' => $transactionId,
            'transaction_ref' => $txRef,
            'hospital_name' => $hospitalLabel,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $conflicts
     */
    private function throwConflict(string $field, int $resourceId, array $conflicts, string $type): void
    {
        $match = collect($conflicts)->first(fn ($row) => ($row['type'] ?? '') === $type && (int) ($row['id'] ?? 0) === $resourceId);

        $resourceLabel = match ($type) {
            'car' => 'รถคันนี้',
            default => User::query()->where('id', $resourceId)->value('full_name') ?? 'บุคลากรที่เลือก',
        };

        $detail = $match
            ? " ({$match['transaction_ref']} — {$match['hospital_name']})"
            : '';

        $message = match ($type) {
            'driver' => "{$resourceLabel} ถูกมอบหมายในทีมอื่นวันนี้แล้ว{$detail}",
            'worker' => "{$resourceLabel} ถูกมอบหมายในทีมอื่นวันนี้แล้ว{$detail}",
            'car' => "{$resourceLabel} ถูกใช้ในทีมอื่นวันนี้แล้ว{$detail}",
            default => 'ทรัพยากรไม่ว่างในวันนี้',
        };

        throw ValidationException::withMessages([$field => $message]);
    }
}
