<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'applies_all_regions',
        'parent_zone_code',
        'parent_zone_name',
        'inactive',
        'update_by',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'update_by' => 'integer',
        'parent_id' => 'integer',
        'applies_all_regions' => 'boolean',
    ];

    public function parentZone(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function thailandProvinces(): BelongsToMany
    {
        return $this->belongsToMany(
            ThailandProvince::class,
            'tb_parent_zone_thailand_province',
            'parent_zone_id',
            'thailand_province_id'
        )->withTimestamps();
    }

    public function thailandProvinceNamesText(): string
    {
        $this->loadMissing('thailandProvinces');

        return $this->thailandProvinces
            ->pluck('name_th')
            ->filter()
            ->implode(', ');
    }

    /** รหัสสาย - จังหวัด (สำหรับคอลัมน์รายการสายงาน) */
    public function routeListLabel(): string
    {
        if (! $this->isRoute()) {
            return (string) $this->parent_zone_name;
        }

        $code = trim((string) ($this->parent_zone_code ?? ''));
        $provinces = $this->routeProvinceListLabel();

        if ($code === '' && $provinces === '') {
            return '—';
        }

        if ($code === '') {
            return $provinces;
        }

        if ($provinces === '') {
            return $code;
        }

        return $code.' - '.$provinces;
    }

    /** รหัสสายอย่างเดียว เช่น สาย 01 (สำหรับตารางแดชบอร์ด) */
    public function routeCodeLabel(): string
    {
        if (! $this->isRoute()) {
            return '—';
        }

        $code = $this->routeCodeDisplayLabel();

        return $code !== '' ? $code : '—';
    }

    /** รหัสสาย - ชื่อจังหวัด (สำหรับหน้าโรงพยาบาล / dropdown สายงาน) */
    public function routeHospitalDisplayLabel(): string
    {
        if (! $this->isRoute()) {
            return (string) $this->parent_zone_name;
        }

        if ($this->isAllRegionsRoute()) {
            return $this->routeListLabel();
        }

        $code = $this->routeCodeDisplayLabel();
        $provinces = $this->routeHospitalProvinceListLabel();

        if ($code === '' && $provinces === '') {
            return '—';
        }

        if ($provinces === '') {
            return $code !== '' ? $code : trim((string) $this->parent_zone_name);
        }

        if ($code === '') {
            return $provinces;
        }

        return $code.' - '.$provinces;
    }

    public function routeHospitalProvinceListLabel(): string
    {
        if ($this->isAllRegionsRoute()) {
            return 'ทุกภูมิภาค';
        }

        $this->loadMissing('thailandProvinces');
        if ($this->thailandProvinces->isNotEmpty()) {
            return $this->thailandProvinces
                ->pluck('name_th')
                ->filter()
                ->map(fn (string $name) => $this->formatProvinceLabel($name))
                ->implode(', ');
        }

        $name = trim((string) $this->parent_zone_name);
        if ($name === '') {
            return '';
        }

        $parts = preg_split('/\s*[,，、\/]\s*/u', $name) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts)));

        return collect($parts)
            ->map(fn (string $part) => $this->formatProvinceLabel($part))
            ->implode(', ');
    }

    private function routeCodeDisplayLabel(): string
    {
        $code = trim((string) ($this->parent_zone_code ?? ''));
        if ($code === '') {
            return '';
        }

        if (preg_match('/^สาย/u', $code)) {
            return $code;
        }

        return 'สาย '.$code;
    }

    private function formatProvinceLabel(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }

        return preg_replace('/^จังหวัด\s*/u', '', $name) ?? $name;
    }

    public function routeProvinceListLabel(): string
    {
        if ($this->isAllRegionsRoute()) {
            return 'ทุกภูมิภาค';
        }

        $this->loadMissing('thailandProvinces');
        if ($this->thailandProvinces->isNotEmpty()) {
            return $this->thailandProvinces->pluck('name_th')->filter()->implode('/');
        }

        $name = trim((string) $this->parent_zone_name);
        if ($name === '') {
            return '';
        }

        $parts = preg_split('/\s*[,，、\/]\s*/u', $name) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts)));

        return implode('/', $parts);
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

    /**
     * เจ้าหน้าที่ในสาย จัดกลุ่มตามตำแหน่ง (แผนก) — คนเดียวหลายตำแหน่งจะอยู่หลายกลุ่ม
     *
     * @return list<array{dep_id: string, department: string, count: int, names: list<string>}>
     */
    public function routeStaffByDepartment(): array
    {
        $this->loadMissing([
            'users' => fn ($q) => $q->where('tb_user.inactive', 0)
                ->orderByRaw('COALESCE(NULLIF(tb_user.full_name, \'\'), tb_user.uname)'),
        ]);

        $this->users->loadMissing(['departments', 'department']);

        /** @var array<string, array{dep_id: string, department: string, names: list<string>}> $groups */
        $groups = [];

        foreach ($this->users as $user) {
            $name = trim((string) ($user->full_name ?: $user->uname));
            if ($name === '') {
                continue;
            }

            $depts = $user->departments->isNotEmpty()
                ? $user->departments
                : ($user->department ? collect([$user->department]) : collect());

            if ($depts->isEmpty()) {
                $key = '__none__';
                if (! isset($groups[$key])) {
                    $groups[$key] = ['dep_id' => '', 'department' => 'ไม่ระบุตำแหน่ง', 'names' => []];
                }
                if (! in_array($name, $groups[$key]['names'], true)) {
                    $groups[$key]['names'][] = $name;
                }

                continue;
            }

            foreach ($depts as $dept) {
                $depId = trim((string) ($dept->dep_id ?? ''));
                $depName = trim((string) ($dept->dep_name ?? ''));
                if ($depName === '') {
                    $depName = $depId !== '' ? $depId : 'ไม่ระบุตำแหน่ง';
                }

                $key = $depId !== '' ? $depId : $depName;
                if (! isset($groups[$key])) {
                    $groups[$key] = ['dep_id' => $depId, 'department' => $depName, 'names' => []];
                }
                if (! in_array($name, $groups[$key]['names'], true)) {
                    $groups[$key]['names'][] = $name;
                }
            }
        }

        $requiredIds = \App\Support\UserWorkRoutePolicy::requiredDepartmentIds();
        $result = array_values($groups);

        usort($result, function (array $a, array $b) use ($requiredIds): int {
            $aRequired = in_array($a['dep_id'], $requiredIds, true);
            $bRequired = in_array($b['dep_id'], $requiredIds, true);
            if ($aRequired !== $bRequired) {
                return $bRequired <=> $aRequired;
            }

            return strcasecmp($a['department'], $b['department']);
        });

        return array_map(static function (array $group): array {
            $group['count'] = count($group['names']);

            return $group;
        }, $result);
    }

    /**
     * ไอคอนและสีสำหรับแสดงจำนวนเจ้าหน้าที่ตามตำแหน่ง
     *
     * @return array{icon: string, tone: string}
     */
    public static function routeStaffDepartmentDisplay(string $depId): array
    {
        return match ($depId) {
            '101' => ['icon' => 'fa-recycle', 'tone' => 'emerald'],
            '501' => ['icon' => 'fa-truck', 'tone' => 'blue'],
            '201', '601' => ['icon' => 'fa-user-gear', 'tone' => 'violet'],
            '301' => ['icon' => 'fa-user-tie', 'tone' => 'indigo'],
            '401' => ['icon' => 'fa-briefcase', 'tone' => 'slate'],
            default => ['icon' => 'fa-user', 'tone' => 'gray'],
        };
    }

    public function routeStaffSummaryText(): string
    {
        $groups = $this->routeStaffByDepartment();
        if ($groups === []) {
            return '';
        }

        return collect($groups)
            ->map(fn (array $g) => $g['department'].' '.$g['count'].' คน')
            ->implode(' | ');
    }

    /** ประเภทโรงพยาบาลที่สายงานทุกภูมิภาครองรับ */
    public function hospitalTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            HospitalType::class,
            'tb_parent_zone_hospital_type',
            'parent_zone_id',
            'hospital_type_id'
        )->withTimestamps();
    }

    public function hospitalTypeNamesText(): string
    {
        if (! $this->isAllRegionsRoute()) {
            return '';
        }

        $this->loadMissing('hospitalTypes');

        return $this->hospitalTypes
            ->pluck('type_name')
            ->filter()
            ->implode(', ');
    }

    public function matchesHospital(Hospital $hospital): bool
    {
        if ($this->isAllRegionsRoute()) {
            $this->loadMissing('hospitalTypes');
            if ($this->hospitalTypes->isEmpty()) {
                return true;
            }

            $typeId = (int) ($hospital->hospital_type_id ?? 0);
            if ($typeId > 0) {
                return $this->hospitalTypes->contains('id', $typeId);
            }

            $typeName = app(\App\Services\HospitalTypeSyncService::class)->resolveTypeName($hospital);
            if ($typeName === null || $typeName === '') {
                return false;
            }

            return $this->hospitalTypes->contains(
                fn (HospitalType $type) => strcasecmp((string) $type->type_name, $typeName) === 0
            );
        }

        $regionId = (int) ($this->parent_id ?? 0);
        $hid = (int) ($hospital->parent_zone_id ?? 0);

        return $hid === (int) $this->id || ($regionId > 0 && $hid === $regionId);
    }

    public function isAllRegionsRoute(): bool
    {
        return (bool) $this->applies_all_regions;
    }

    /** ระดับภาค (ไม่มี parent และไม่ใช่สายทุกภูมิภาค) */
    public function isRegion(): bool
    {
        return $this->parent_id === null && ! $this->isAllRegionsRoute();
    }

    /** ระดับสายงาน (อยู่ภายใต้ภาค หรือครอบคลุมทุกภูมิภาค) */
    public function isRoute(): bool
    {
        return $this->parent_id !== null || $this->isAllRegionsRoute();
    }

    public function routeRegionLabel(): string
    {
        if ($this->isAllRegionsRoute()) {
            return 'ทุกภูมิภาค';
        }

        $region = $this->relationLoaded('parentZone') ? $this->parentZone : $this->parentZone()->first();
        if ($region === null) {
            return '—';
        }

        $name = trim((string) $region->parent_zone_name);
        $code = trim((string) ($region->parent_zone_code ?? ''));

        return $code !== '' ? $name.' ('.$code.')' : $name;
    }

    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /** เฉพาะภาค (ใช้ dropdown สำหรับสร้างสาย) */
    public function scopeRegions($query)
    {
        return $query->whereNull('parent_id')->where('applies_all_regions', false);
    }

    /** เฉพาะสายงาน */
    public function scopeRoutes($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('parent_id')
                ->orWhere('applies_all_regions', true);
        });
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
        if ($this->isAllRegionsRoute()) {
            return (string) $this->parent_zone_name;
        }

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
     * นับ รพ./โรงกำจัด ภายใต้ภูมิภาค (ผูกที่ภูมิภาคโดยตรง + ผูกที่สายย่อย) สำหรับรายการภูมิภาค
     */
    public function scopeWithRegionTreeEntityCounts(Builder $query): Builder
    {
        return $query->addSelect([
            'hospitals_count' => Hospital::query()
                ->selectRaw('count(*)')
                ->where('tb_hospital.inactive', 0)
                ->where(function (Builder $inner) {
                    $inner->whereColumn('tb_hospital.parent_zone_id', 'tb_parent_zone.id')
                        ->orWhereIn('tb_hospital.parent_zone_id', function ($sub) {
                            $sub->select('id')
                                ->from('tb_parent_zone as pz_route_h')
                                ->whereColumn('pz_route_h.parent_id', 'tb_parent_zone.id');
                        });
                }),
            'factories_count' => Factory::query()
                ->selectRaw('count(*)')
                ->where('tb_factory.inactive', 0)
                ->where(function (Builder $inner) {
                    $inner->whereColumn('tb_factory.parent_zone_id', 'tb_parent_zone.id')
                        ->orWhereIn('tb_factory.parent_zone_id', function ($sub) {
                            $sub->select('id')
                                ->from('tb_parent_zone as pz_route_f')
                                ->whereColumn('pz_route_f.parent_id', 'tb_parent_zone.id');
                        });
                }),
        ]);
    }

    public function countHospitalsInRegionTree(): int
    {
        if (! $this->isRegion()) {
            return 0;
        }

        return (int) Hospital::query()
            ->where('inactive', 0)
            ->where(function ($q) {
                $q->where('parent_zone_id', $this->id)
                    ->orWhereIn('parent_zone_id', function ($sub) {
                        $sub->select('id')
                            ->from('tb_parent_zone')
                            ->where('parent_id', $this->id);
                    });
            })
            ->count();
    }

    public function countFactoriesInRegionTree(): int
    {
        if (! $this->isRegion()) {
            return 0;
        }

        return (int) Factory::query()
            ->where('inactive', 0)
            ->where(function ($q) {
                $q->where('parent_zone_id', $this->id)
                    ->orWhereIn('parent_zone_id', function ($sub) {
                        $sub->select('id')
                            ->from('tb_parent_zone')
                            ->where('parent_id', $this->id);
                    });
            })
            ->count();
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
