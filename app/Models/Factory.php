<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Factory extends Model
{
    protected $table = 'tb_factory';
    
    protected $fillable = [
        'inactive',
        'shot_name',
        'full_name',
        'factory_code',
        'address',
        'phone',
        'fax',
        'latitude',
        'longitude',
        'note',
        'parent_zone_id',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'parent_zone_id' => 'integer',
        'update_by' => 'integer',
    ];

    // Relationships
    public function parentZone()
    {
        return $this->belongsTo(ParentZone::class, 'parent_zone_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'factory_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }
}
