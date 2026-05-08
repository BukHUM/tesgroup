<?php

namespace App\Models;

class TransactionArchive extends Transaction
{
    protected $table = 'tb_transaction_archive';

    public function details()
    {
        return $this->hasMany(TransactionDtlArchive::class, 'transaction_id');
    }

    public function signatures()
    {
        return $this->hasMany(TransactionSignArchive::class, 'transaction_id');
    }
}
