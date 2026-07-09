<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionCollectionPhoto extends Model
{
    protected $table = 'tb_transaction_collection_photo';

    protected $fillable = [
        'transaction_id',
        'kind',
        'storage_path',
        'taken_by',
        'taken_at',
        'latitude',
        'longitude',
        'inactive',
    ];

    protected $casts = [
        'taken_at' => 'datetime',
        'inactive' => 'integer',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }
}
