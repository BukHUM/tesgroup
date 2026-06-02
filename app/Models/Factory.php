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

    /** ภูมิภาค (ระดับภาค) ที่โรงกำจัดสังกัด — ถ้าเลือกสายงานใช้ parent_id ของสาย */
    public function resolvedRegionId(): ?int
    {
        $this->loadMissing('parentZone');
        $zone = $this->parentZone;
        if ($zone === null) {
            return null;
        }
        if ($zone->isAllRegionsRoute()) {
            return null;
        }

        return $zone->parent_id !== null ? (int) $zone->parent_id : (int) $zone->id;
    }

    public function regionZoneName(): ?string
    {
        $this->loadMissing(['parentZone.parentZone']);
        $zone = $this->parentZone;
        if ($zone === null) {
            return null;
        }
        if ($zone->isAllRegionsRoute()) {
            return 'ทุกภูมิภาค';
        }

        if ($zone->parent_id === null) {
            return $zone->parent_zone_name;
        }

        return $zone->parentZone?->parent_zone_name ?? $zone->parent_zone_name;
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

    public function hasCoordinates(): bool
    {
        return filled($this->latitude) && filled($this->longitude);
    }
}
