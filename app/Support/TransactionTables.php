<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Live vs unified (live + archive) table names for queries.
 */
class TransactionTables
{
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
        return Schema::hasTable('vw_transaction_all') ? 'vw_transaction_all' : 'tb_transaction';
    }

    /** Unified detail rows for aggregates / joins. */
    public static function allTransactionDtl(): string
    {
        return Schema::hasTable('vw_transaction_dtl_all') ? 'vw_transaction_dtl_all' : 'tb_transaction_dtl';
    }

    public static function allTransactionSign(): string
    {
        return Schema::hasTable('vw_transaction_sign_all') ? 'vw_transaction_sign_all' : 'tb_transaction_sign';
    }
}
