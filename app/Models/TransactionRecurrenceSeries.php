<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransactionRecurrenceSeries extends Model
{
    protected $table = 'tb_transaction_recurrence_series';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'hospital_id',
        'factory_id',
        'route_parent_zone_id',
        'anchor_transaction_id',
        'frequency',
        'schedule_json',
        'doc_date_start',
        'repeat_until',
        'occurrence_count',
        'created_by',
    ];

    protected $casts = [
        'hospital_id' => 'integer',
        'factory_id' => 'integer',
        'route_parent_zone_id' => 'integer',
        'anchor_transaction_id' => 'integer',
        'schedule_json' => 'array',
        'doc_date_start' => 'date',
        'repeat_until' => 'date',
        'occurrence_count' => 'integer',
        'created_by' => 'integer',
    ];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    public function anchorTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'anchor_transaction_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'recurrence_series_id', 'id')
            ->orderBy('recurrence_index');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
