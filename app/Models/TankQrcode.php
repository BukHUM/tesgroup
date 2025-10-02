<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TankQrcode extends Model
{
    protected $table = 'tb_tank_qrcde';
    
    protected $fillable = [
        'tank_weight',
        'qrcode',
        'inactive',
        'buy_id',
        'gen_lot',
        'update_by',
        'seq',
        'hospital_id',
        'status',
        'onsite',
        'number',
        'tag_company_name',
    ];

    protected $casts = [
        'tank_weight' => 'decimal:2',
        'inactive' => 'integer',
        'buy_id' => 'integer',
        'update_by' => 'integer',
        'seq' => 'integer',
        'hospital_id' => 'integer',
        'status' => 'integer',
    ];
}
