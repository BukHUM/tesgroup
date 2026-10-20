<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferShipmentItem extends Model
{
    protected $table = 'tb_transfer_shipment_item';

    protected $fillable = [
        'transfer_shipment_id',
        'transfer_load_id',
        'weight_kg_snapshot',
    ];

    protected $casts = [
        'transfer_shipment_id' => 'integer',
        'transfer_load_id' => 'integer',
        'weight_kg_snapshot' => 'decimal:2',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(TransferShipment::class, 'transfer_shipment_id');
    }

    public function transferLoad(): BelongsTo
    {
        return $this->belongsTo(TransferLoad::class, 'transfer_load_id');
    }
}
