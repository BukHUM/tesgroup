<?php

namespace App\Support;

use App\Models\Transaction;
use App\Services\TransactionPersonnelService;
use App\Services\TransactionTankService;

/**
 * Resolve form field values for create (null model) vs edit.
 */
final class TransactionFormValues
{
    /**
     * @return \Closure(string, mixed): mixed
     */
    public static function resolver(?Transaction $transaction = null): \Closure
    {
        return function (string $field, mixed $default = '') use ($transaction) {
            $old = old($field);

            return $old !== null && $old !== '' ? $old : self::fromModel($transaction, $field, $default);
        };
    }

    private static function fromModel(?Transaction $transaction, string $field, mixed $default): mixed
    {
        if ($transaction === null) {
            return $default;
        }

        $personnel = app(TransactionPersonnelService::class);

        return match ($field) {
            'doc_date' => $transaction->doc_date?->format('Y-m-d') ?? $default,
            'driver_id' => $personnel->resolveDriverId($transaction) ?? $default,
            'worker_id1' => $personnel->resolveWorkerId($transaction, 1) ?? $default,
            'worker_id2' => $personnel->resolveWorkerId($transaction, 2) ?? $default,
            'worker_id3' => $personnel->resolveWorkerId($transaction, 3) ?? $default,
            'worker_id4' => $personnel->resolveWorkerId($transaction, 4) ?? $default,
            'worker_id5' => $personnel->resolveWorkerId($transaction, 5) ?? $default,
            default => $transaction->{$field} ?? $default,
        };
    }
}
