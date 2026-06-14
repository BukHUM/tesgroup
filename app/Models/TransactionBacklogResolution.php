<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionBacklogResolution extends Model
{
    protected $table = 'tb_transaction_backlog_resolutions';

    protected $fillable = [
        'batch_id',
        'source_transaction_id',
        'action',
        'target_transaction_id',
        'target_doc_date',
        'reason_code',
        'reason_note',
        'resolved_by',
        'resolved_at',
        'client',
        'meta_json',
    ];

    protected $casts = [
        'source_transaction_id' => 'integer',
        'target_transaction_id' => 'integer',
        'target_doc_date' => 'date',
        'resolved_by' => 'integer',
        'resolved_at' => 'datetime',
        'meta_json' => 'array',
    ];

    public function sourceTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'source_transaction_id');
    }

    public function targetTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'target_transaction_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
