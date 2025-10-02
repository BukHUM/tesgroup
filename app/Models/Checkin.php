<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Checkin extends Model
{
    protected $table = 'tb_checkin';
    
    protected $fillable = [
        'inactive',
        'user_id',
        'checkin_datetime',
        'latitude',
        'longitude',
        'chk_address',
        'update_by',
        'data_type',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'checkin_datetime' => 'datetime',
        'update_by' => 'integer',
    ];
}
