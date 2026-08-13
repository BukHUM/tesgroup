<?php

namespace App\Models;

use App\Support\CollectionCancelReason;
use App\Support\CollectionCancelStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionCancelRequest extends Model
{
    protected $table = 'tb_collection_cancel_requests';

    protected $fillable = [
        'transaction_id',
        'user_id',
        'route_parent_zone_id',
        'reason_code',
        'reason_note',
        'status',
        'latitude',
        'longitude',
        'reviewed_by',
        'reviewed_at',
        'reject_reason',
    ];

    protected function casts(): array
    {
        return [
            'transaction_id' => 'integer',
            'user_id' => 'integer',
            'route_parent_zone_id' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function workRoute(): BelongsTo
    {
        return $this->belongsTo(ParentZone::class, 'route_parent_zone_id');
    }

    public function isPending(): bool
    {
        return $this->status === CollectionCancelStatus::PENDING;
    }

    public function statusLabel(): string
    {
        return CollectionCancelStatus::label((string) $this->status);
    }

    public function reasonLabel(): string
    {
        return CollectionCancelReason::label((string) $this->reason_code);
    }
}
