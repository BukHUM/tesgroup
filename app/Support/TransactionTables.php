<?php

namespace App\Support;

/**
 * Live vs unified (live + archive) table names for queries.
 */
class TransactionTables
{
    private static ?string $resolvedAllTransactions = null;

    private static ?string $resolvedAllTransactionDtl = null;

    private static ?string $resolvedAllTransactionSign = null;

    public static function liveTransactions(): string
    {
        return 'tb_transaction';
    }

    public static function liveTransactionDtl(): string
    {
        return 'tb_transaction_dtl';
    }

    public static function liveTransactionSign(): string
    {
        return 'tb_transaction_sign';
    }

    /** Unified header rows for reports and listings (live ∪ archive). */
    public static function allTransactions(): string
    {
        if (self::$resolvedAllTransactions !== null) {
            return self::$resolvedAllTransactions;
        }

        self::$resolvedAllTransactions = SchemaCache::hasTable('vw_transaction_all')
            ? 'vw_transaction_all'
            : 'tb_transaction';

        return self::$resolvedAllTransactions;
    }

    /** Unified detail rows for aggregates / joins. */
    public static function allTransactionDtl(): string
    {
        if (self::$resolvedAllTransactionDtl !== null) {
            return self::$resolvedAllTransactionDtl;
        }

        self::$resolvedAllTransactionDtl = SchemaCache::hasTable('vw_transaction_dtl_all')
            ? 'vw_transaction_dtl_all'
            : 'tb_transaction_dtl';

        return self::$resolvedAllTransactionDtl;
    }

    public static function allTransactionSign(): string
    {
        if (self::$resolvedAllTransactionSign !== null) {
            return self::$resolvedAllTransactionSign;
        }

        self::$resolvedAllTransactionSign = SchemaCache::hasTable('vw_transaction_sign_all')
            ? 'vw_transaction_sign_all'
            : 'tb_transaction_sign';

        return self::$resolvedAllTransactionSign;
    }

    public static function hasTransactionArchive(): bool
    {
        return SchemaCache::hasTable('tb_transaction_archive');
    }
}
