<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParentZone extends Model
{
    protected $table = 'tb_parent_zone';
    
    protected $fillable = [
        'parent_zone_code',
        'parent_zone_name',
        'inactive',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'update_by' => 'integer',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }
}
