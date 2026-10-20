<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferLoad extends Model
{
    protected $table = 'tb_transfer_load';

    protected $fillable = [
        'transaction_id',
        'loaded_onto_car_id',
        'weight_kg',
        'loaded_at',
        'loaded_by',
        'transfer_factory_id',
        'photo_path',
        'transfer_shipment_id',
        'inactive',
    ];

    protected $casts = [
        'transaction_id' => 'integer',
        'loaded_onto_car_id' => 'integer',
        'weight_kg' => 'decimal:2',
        'loaded_at' => 'datetime',
        'loaded_by' => 'integer',
        'transfer_factory_id' => 'integer',
        'transfer_shipment_id' => 'integer',
        'inactive' => 'integer',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function loadedOntoCar(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'loaded_onto_car_id');
    }

    public function transferFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'transfer_factory_id');
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(TransferShipment::class, 'transfer_shipment_id');
    }

    public function loadedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'loaded_by');
    }

    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    public function scopeUnassigned($query)
    {
        return $query->whereNull('transfer_shipment_id');
    }
}
