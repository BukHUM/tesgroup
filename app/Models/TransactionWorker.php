<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionWorker extends Model
{
    public const ROLE_DRIVER = 'driver';

    public const ROLE_WORKER = 'worker';

    protected $table = 'tb_transaction_worker';

    protected $fillable = [
        'transaction_id',
        'user_id',
        'role',
        'seq',
        'inactive',
    ];

    protected $casts = [
        'transaction_id' => 'integer',
        'user_id' => 'integer',
        'seq' => 'integer',
        'inactive' => 'integer',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
