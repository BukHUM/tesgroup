<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemGroup extends Model
{
    protected $table = 'tb_itemgroup';
    
    protected $fillable = [
        'item_group_name',
        'inactive',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'update_by' => 'integer',
    ];
}
