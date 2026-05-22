<?php

namespace App\Support;

use App\Models\Transaction;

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

        return match ($field) {
            'doc_date' => $transaction->doc_date?->format('Y-m-d') ?? $default,
            default => $transaction->{$field} ?? $default,
        };
    }
}
