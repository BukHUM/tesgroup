<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Services\TransactionRefNoService;

class TransactionObserver
{
    public function created(Transaction $transaction): void
    {
        if (trim((string) ($transaction->ref_no ?? '')) !== '') {
            return;
        }

        app(TransactionRefNoService::class)->assignIfEmpty($transaction);
    }
}
