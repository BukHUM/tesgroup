<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrcodePrefix extends Model
{
    protected $table = 'tb_qrcode_pre_fix';
    
    protected $primaryKey = 'qrcode_pre_fix_id';
    
    public $incrementing = false;
    
    protected $keyType = 'string';
    
    protected $fillable = [
        'qrcode_pre_fix_id',
        'qrcode_pre_fix_name',
        'qrcode_pre_fix_code',
        'inactive',
        'use_table',
        'description',
    ];

    protected $casts = [
        'inactive' => 'integer',
    ];
}
