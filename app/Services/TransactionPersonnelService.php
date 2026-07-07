<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionWorker;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4/7 — พนักงาน/คนขับใน tb_transaction_worker (ไม่ใช้ worker_id1–5 บนหัวรายการ).
 */
class TransactionPersonnelService
{
    /** @var array<string, bool>|null */
    private static ?array $transactionColumnExists = null;

    /** @var bool|null */
    private static ?bool $transactionWorkerTableExists = null;
    /**
     * @param  array<int, int>  $workersBySeq  seq 1–5 => user_id
     */
    public function persistPersonnel(int $transactionId, ?int $driverId, array $workersBySeq = []): void
    {
        if ($transactionId <= 0 || ! $this->transactionWorkerTableExists()) {
            return;
        }

        $now = now();

        DB::table('tb_transaction_worker')
            ->where('transaction_id', $transactionId)
            ->delete();

        $rows = [];
        if ($driverId !== null && $driverId > 0) {
            $rows[] = $this->junctionRow($transactionId, $driverId, TransactionWorker::ROLE_DRIVER, 1, $now);
        }

        foreach ($workersBySeq as $seq => $userId) {
            $seq = (int) $seq;
            $userId = (int) $userId;
            if ($seq < 1 || $seq > 5 || $userId <= 0) {
                continue;
            }
            $rows[] = $this->junctionRow($transactionId, $userId, TransactionWorker::ROLE_WORKER, $seq, $now);
        }

        if ($rows !== []) {
            DB::table('tb_transaction_worker')->insert($rows);
        }
    }

    /**
     * @param  array{driver_id?: ?int, workers?: array<int, int>}|null  $payload
     */
    public function afterSave(Transaction $transaction, ?array $payload = null): void
    {
        if ($payload !== null) {
            $this->persistPersonnel(
                (int) $transaction->id,
                $payload['driver_id'] ?? null,
                $payload['workers'] ?? [],
            );

            return;
        }

        $driverId = (int) ($transaction->driver_id ?? 0);

        $this->persistPersonnel(
            (int) $transaction->id,
            $driverId > 0 ? $driverId : null,
            [],
        );
    }

    public function resolveDriverId(Transaction $transaction): ?int
    {
        $fromJunction = $this->junctionUserId($transaction, TransactionWorker::ROLE_DRIVER, 1);

        if ($fromJunction !== null) {
            return $fromJunction;
        }

        $legacy = (int) ($transaction->driver_id ?? 0);

        return $legacy > 0 ? $legacy : null;
    }

    public function resolveWorkerId(Transaction $transaction, int $seq): ?int
    {
        if ($seq < 1 || $seq > 5) {
            return null;
        }

        $fromJunction = $this->junctionUserId($transaction, TransactionWorker::ROLE_WORKER, $seq);

        if ($fromJunction !== null) {
            return $fromJunction;
        }

        if ($this->transactionHasColumn('worker_id'.$seq)) {
            $legacy = (int) ($transaction->{'worker_id'.$seq} ?? 0);

            return $legacy > 0 ? $legacy : null;
        }

        return null;
    }

    public function resolveDriverUser(Transaction $transaction): ?User
    {
        $driverId = $this->resolveDriverId($transaction);
        if ($driverId === null) {
            return null;
        }

        $loaded = $transaction->relationLoaded('driver') ? $transaction->driver : null;
        if ($loaded !== null && (int) $loaded->id === $driverId) {
            return $loaded;
        }

        if ($transaction->relationLoaded('transactionWorkers')) {
            $junctionDriver = $transaction->transactionWorkers->first(
                fn (TransactionWorker $w) => (int) $w->inactive === 0
                    && $w->role === TransactionWorker::ROLE_DRIVER
                    && (int) $w->seq === 1
            );
            if ($junctionDriver?->relationLoaded('user') && $junctionDriver->user !== null) {
                return $junctionDriver->user;
            }
        }

        return User::query()->find($driverId, ['id', 'full_name', 'uname', 'user_code']);
    }

    /**
     * @return Collection<int, User>
     */
    public function resolveWorkerUsers(Transaction $transaction): Collection
    {
        if ($transaction->relationLoaded('transactionWorkers')) {
            $fromJunction = $transaction->transactionWorkers
                ->where('inactive', 0)
                ->where('role', TransactionWorker::ROLE_WORKER)
                ->sortBy('seq')
                ->values();

            if ($fromJunction->isNotEmpty()) {
                return $fromJunction
                    ->map(function (TransactionWorker $row) {
                        if ($row->relationLoaded('user') && $row->user !== null) {
                            return $row->user;
                        }

                        return User::query()->find($row->user_id, ['id', 'full_name', 'uname', 'user_code']);
                    })
                    ->filter()
                    ->values();
            }
        }

        $workerIds = [];
        foreach (range(1, 5) as $seq) {
            $userId = $this->resolveWorkerId($transaction, $seq);
            if ($userId !== null) {
                $workerIds[$seq] = $userId;
            }
        }

        if ($workerIds === []) {
            return collect();
        }

        $usersById = User::query()
            ->whereIn('id', array_values($workerIds))
            ->get(['id', 'full_name', 'uname', 'user_code'])
            ->keyBy('id');

        return collect($workerIds)
            ->sortKeys()
            ->map(fn (int $userId) => $usersById->get($userId))
            ->filter()
            ->values();
    }

    private function junctionUserId(Transaction $transaction, string $role, int $seq): ?int
    {
        $txId = (int) $transaction->id;
        if ($txId <= 0) {
            return null;
        }

        if ($transaction->relationLoaded('transactionWorkers')) {
            $row = $transaction->transactionWorkers->first(
                fn (TransactionWorker $w) => (int) $w->inactive === 0
                    && $w->role === $role
                    && (int) $w->seq === $seq
            );

            return $row !== null && (int) $row->user_id > 0 ? (int) $row->user_id : null;
        }

        if (! $this->transactionWorkerTableExists()) {
            return null;
        }

        $userId = TransactionWorker::query()
            ->where('transaction_id', $txId)
            ->where('inactive', 0)
            ->where('role', $role)
            ->where('seq', $seq)
            ->value('user_id');

        return $userId !== null && (int) $userId > 0 ? (int) $userId : null;
    }

    private function transactionHasColumn(string $column): bool
    {
        if (self::$transactionColumnExists === null) {
            self::$transactionColumnExists = [];
        }

        if (! array_key_exists($column, self::$transactionColumnExists)) {
            self::$transactionColumnExists[$column] = Schema::hasColumn('tb_transaction', $column);
        }

        return self::$transactionColumnExists[$column];
    }

    private function transactionWorkerTableExists(): bool
    {
        return self::$transactionWorkerTableExists ??= Schema::hasTable('tb_transaction_worker');
    }

    /**
     * @return array<string, mixed>
     */
    private function junctionRow(int $transactionId, int $userId, string $role, int $seq, $now): array
    {
        return [
            'transaction_id' => $transactionId,
            'user_id' => $userId,
            'role' => $role,
            'seq' => $seq,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
