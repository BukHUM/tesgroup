<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
        'can_receive_transfer',
        'can_dispose',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'parent_zone_id' => 'integer',
        'can_receive_transfer' => 'boolean',
        'can_dispose' => 'boolean',
        'update_by' => 'integer',
    ];

    // Relationships
    public function parentZone(): BelongsTo
    {
        return $this->belongsTo(ParentZone::class, 'parent_zone_id');
    }

    /** ภูมิภาคที่โรงกำจัดรับขยะได้ (หลายภูมิภาค) */
    public function regions(): BelongsToMany
    {
        return $this->belongsToMany(
            ParentZone::class,
            'tb_factory_parent_zone',
            'factory_id',
            'parent_zone_id'
        )->withTimestamps();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'update_by');
    }

    /** @return list<int> */
    public function servedRegionIds(): array
    {
        if (! $this->relationLoaded('regions') && $this->exists) {
            $this->loadMissing('regions');
        }

        if ($this->relationLoaded('regions') && $this->regions->isNotEmpty()) {
            return $this->regions->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        }

        $resolved = $this->resolvedRegionId();

        return $resolved !== null ? [$resolved] : [];
    }

    public function servesRegion(int $regionId): bool
    {
        return in_array($regionId, $this->servedRegionIds(), true);
    }

    /** @return list<string> */
    public function regionNamesList(): array
    {
        if (! $this->relationLoaded('regions') && $this->exists) {
            $this->loadMissing('regions');
        }

        if ($this->relationLoaded('regions') && $this->regions->isNotEmpty()) {
            return $this->regions->pluck('parent_zone_name')->filter()->values()->all();
        }

        $name = $this->legacySingleRegionName();

        return $name !== null ? [$name] : [];
    }

    public function regionZoneName(): ?string
    {
        $names = $this->regionNamesList();

        return $names !== [] ? implode(', ', $names) : null;
    }

    private function legacySingleRegionName(): ?string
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
