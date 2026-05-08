<?php

namespace App\Models;

class TransactionDtlArchive extends TransactionDtl
{
    protected $table = 'tb_transaction_dtl_archive';

    public function transaction()
    {
        return $this->belongsTo(TransactionArchive::class, 'transaction_id');
    }
}
