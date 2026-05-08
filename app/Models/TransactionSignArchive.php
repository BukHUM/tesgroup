<?php

namespace App\Models;

class TransactionSignArchive extends TransactionSign
{
    protected $table = 'tb_transaction_sign_archive';

    public function transaction()
    {
        return $this->belongsTo(TransactionArchive::class, 'transaction_id');
    }
}
