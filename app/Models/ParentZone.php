<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParentZone extends Model
{
    protected $table = 'tb_parent_zone';

    /**
     * รหัสภูมิภาคมาตรฐาน 7 ภูมิภาค (ลำดับแสดงผล / สรุปรายงาน)
     */
    public const STANDARD_REGION_CODES = [
        'BANGKOK',
        'CENTRAL',
        'NORTH',
        'EAST',
        'WEST',
        'SOUTH',
        'NORTHEAST',
    ];

    protected $fillable = [
        'parent_id',
        'parent_zone_code',
        'parent_zone_name',
        'inactive',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'update_by' => 'integer',
        'parent_id' => 'integer',
    ];

    public function parentZone(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function childZones(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('parent_zone_code')->orderBy('parent_zone_name');
    }

    public function hospitals(): HasMany
    {
        return $this->hasMany(Hospital::class, 'parent_zone_id');
    }

    public function factories(): HasMany
    {
        return $this->hasMany(Factory::class, 'parent_zone_id');
    }

    /** รถที่ผูกกับสายงานนี้ */
    public function cars(): BelongsToMany
    {
        return $this->belongsToMany(Car::class, 'tb_car_parent_zone', 'parent_zone_id', 'car_id')
            ->withTimestamps();
    }

    /** พนักงานที่ผูกกับสายงานนี้ */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tb_user_parent_zone', 'parent_zone_id', 'user_id')
            ->withTimestamps();
    }

    /** ระดับภาค (ไม่มี parent) */
    public function isRegion(): bool
    {
        return $this->parent_id === null;
    }

    /** ระดับสายงาน (อยู่ภายใต้ภาค) */
    public function isRoute(): bool
    {
        return $this->parent_id !== null;
    }

    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /** เฉพาะภาค (ใช้ dropdown สำหรับสร้างสาย) */
    public function scopeRegions($query)
    {
        return $query->whereNull('parent_id');
    }

    /** เฉพาะสายงาน */
    public function scopeRoutes($query)
    {
        return $query->whereNotNull('parent_id');
    }

    /** กันวงโซ่: ถ้าเลือก parent ที่เป็นลูกหลานของโหนดนี้ จะทำให้เกิด cycle */
    public static function wouldAssignParentCreateCycle(self $zone, int $newParentId): bool
    {
        if ((int) $newParentId === (int) $zone->id) {
            return true;
        }

        $walker = self::query()->find($newParentId);
        $guard = 0;
        while ($walker && $guard < 64) {
            if ((int) $walker->id === (int) $zone->id) {
                return true;
            }
            $walker = $walker->parentZone;
            $guard++;
        }

        return false;
    }

    /**
     * ชื่อแสดงผลแบบมี prefix ภาค
     * ถ้าชื่อสายขึ้นต้นด้วยชื่อภาคอยู่แล้ว (ข้อมูล master ซ้ำ) จะไม่ต่อเป็น "ภาคเหนือ → ภาคเหนือ — …"
     */
    public function getDisplayLabelAttribute(): string
    {
        if ($this->isRoute() && $this->relationLoaded('parentZone') && $this->parentZone) {
            $region = trim((string) $this->parentZone->parent_zone_name);
            $route = trim((string) $this->parent_zone_name);

            if ($region !== '' && $route !== '' && str_starts_with($route, $region)) {
                $suffix = substr($route, strlen($region));
                $suffix = preg_replace('/^[\s\-–—→]+/u', '', (string) $suffix);
                $suffix = trim($suffix);
                if ($suffix !== '') {
                    return $region.' → '.$suffix;
                }

                return $region;
            }

            return $region !== '' ? $region.' → '.$route : $route;
        }

        return (string) $this->parent_zone_name;
    }

    /**
     * โรงพยาบาลทั้งหมดภายใต้ภูมิภาค: ผูกที่ภูมิภาคโดยตรง + ผูกที่สายย่อย
     * (ต้อง eager load childZones.hospitals และ hospitals)
     */
    public function allHospitalsInRegionTree()
    {
        if (! $this->isRegion()) {
            return collect();
        }

        $fromRoutes = $this->relationLoaded('childZones')
            ? $this->childZones->flatMap(fn (self $z) => $z->relationLoaded('hospitals') ? $z->hospitals : collect())
            : collect();

        $direct = $this->relationLoaded('hospitals') ? $this->hospitals : collect();

        return $direct->concat($fromRoutes)->unique('id')->sortBy('hospital_name')->values();
    }

    /**
     * โรงกำจัดมูลฝอยทั้งหมดภายใต้ภูมิภาค: ผูกที่ภูมิภาคโดยตรง + ผูกที่สายย่อย
     * (ต้อง eager load childZones.factories และ factories)
     */
    public function allFactoriesInRegionTree()
    {
        if (! $this->isRegion()) {
            return collect();
        }

        $fromRoutes = $this->relationLoaded('childZones')
            ? $this->childZones->flatMap(fn (self $z) => $z->relationLoaded('factories') ? $z->factories : collect())
            : collect();

        $direct = $this->relationLoaded('factories') ? $this->factories : collect();

        return $direct->concat($fromRoutes)->unique('id')->sortBy('shot_name')->values();
    }
}
