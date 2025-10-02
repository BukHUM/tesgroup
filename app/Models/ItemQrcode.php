<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemQrcode extends Model
{
    protected $table = 'tb_item_qrcde';
    
    protected $fillable = [
        'qrcode',
        'inactive',
        'buy_id',
        'gen_lot',
        'update_by',
        'seq',
        'item_group_id',
        'data_type',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'buy_id' => 'integer',
        'update_by' => 'integer',
        'seq' => 'integer',
        'item_group_id' => 'integer',
    ];
}
