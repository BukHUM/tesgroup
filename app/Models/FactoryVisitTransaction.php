<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactoryVisitTransaction extends Model
{
    protected $table = 'tb_factory_visit_transaction';

    protected $fillable = [
        'factory_visit_id',
        'transaction_id',
        'approval_status',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'factory_visit_id' => 'integer',
        'transaction_id' => 'integer',
        'approved_by' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(FactoryVisit::class, 'factory_visit_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }
}
