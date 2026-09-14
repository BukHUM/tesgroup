<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionCustomerConfirmation extends Model
{
    protected $table = 'tb_transaction_customer_confirmation';

    protected $fillable = [
        'transaction_id',
        'pin_hash',
        'pin_expires_at',
        'pin_ready_latitude',
        'pin_ready_longitude',
        'signature_pin_verified_at',
        'portal_deferred_at',
        'confirmed_at',
        'confirmed_via',
        'confirmed_latitude',
        'confirmed_longitude',
        'confirmed_by_line_user_id',
        'confirmed_by_user_id',
        'equipment_on_truck_at',
    ];

    protected $casts = [
        'pin_expires_at' => 'datetime',
        'signature_pin_verified_at' => 'datetime',
        'portal_deferred_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'equipment_on_truck_at' => 'datetime',
    ];

    public function isPortalDeferred(): bool
    {
        return $this->portal_deferred_at !== null && ! $this->isConfirmed();
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function pinIsActive(): bool
    {
        if ($this->pin_hash === null || $this->pin_expires_at === null) {
            return false;
        }

        return $this->pin_expires_at->isFuture() && ! $this->isConfirmed();
    }
}
