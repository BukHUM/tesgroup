<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionSatisfaction extends Model
{
    protected $table = 'tb_collection_satisfaction';

    protected $fillable = [
        'transaction_id',
        'score',
        'comment',
        'line_user_id',
        'submitted_at',
    ];

    protected $casts = [
        'transaction_id' => 'integer',
        'score' => 'integer',
        'submitted_at' => 'datetime',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    /** @return HasMany<CollectionSatisfactionMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(CollectionSatisfactionMedia::class, 'collection_satisfaction_id')->orderBy('sort_order');
    }
}
