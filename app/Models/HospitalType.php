<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HospitalType extends Model
{
    protected $table = 'tb_hospital_type';

    protected $fillable = [
        'inactive',
        'type_name',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'update_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'update_by');
    }

    public function hospitals(): HasMany
    {
        return $this->hasMany(Hospital::class, 'hospital_type_id');
    }

    public function parentZones(): BelongsToMany
    {
        return $this->belongsToMany(
            ParentZone::class,
            'tb_parent_zone_hospital_type',
            'hospital_type_id',
            'parent_zone_id'
        )->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    public function getStatusTextAttribute(): string
    {
        return $this->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน';
    }
}
