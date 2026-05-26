<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TankQrcode extends Model
{
    protected $table = 'tb_tank_qrcde';

    protected $fillable = [
        'tank_code',
        'tank_name',
        'qrcode',
        'capacity',
        'tank_weight',
        'material',
        'color',
        'note',
        'location_note',
        'latitude',
        'longitude',
        'photo_path',
        'hospital_id',
        'inactive',
        'buy_id',
        'gen_lot',
        'update_by',
        'seq',
        'status',
        'onsite',
        'number',
        'tag_company_name',
    ];

    protected $casts = [
        'tank_weight' => 'decimal:2',
        'capacity' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'inactive' => 'integer',
        'buy_id' => 'integer',
        'update_by' => 'integer',
        'seq' => 'integer',
        'hospital_id' => 'integer',
        'status' => 'integer',
    ];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'update_by');
    }
}
