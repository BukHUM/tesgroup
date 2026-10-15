<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\ThailandProvince;
use App\Models\User;
use App\Support\ThailandProvinceRegionMapper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RouteEntityAssignmentService
{
    public function __construct(
        private readonly HospitalRegionAssignerService $regionAssigner,
    ) {}

    /**
     * @return Collection<int, User>
     */
    public function assignableUsers(ParentZone $route): Collection
    {
        $this->assertRoute($route);

        return User::query()
            ->active()
            ->with(['departments', 'department'])
            ->orderByRaw('COALESCE(NULLIF(full_name, \'\'), uname)')
            // user_level required for belongsTo department() under Model::shouldBeStrict()
            ->get(['id', 'full_name', 'uname', 'user_code', 'user_level']);
    }

    /**
     * @return Collection<int, Hospital>
     */
    public function assignableHospitals(ParentZone $route): Collection
    {
        $this->assertRoute($route);

        $hospitals = $this->assignableHospitalQuery($route)
            ->orderBy('hospital_name')
            ->get();

        return $this->filterHospitalsByRouteProvinces($route, $hospitals);
    }

    public function hospitalAssignScopeLabel(ParentZone $route): string
    {
        $route->loadMissing('thailandProvinces');
        $provinceNames = $route->thailandProvinces
            ->pluck('name_th')
            ->filter(fn ($name) => filled($name))
            ->values();

        if ($provinceNames->isNotEmpty()) {
            return 'เฉพาะโรงพยาบาลใน '.$provinceNames->implode(', ').' ที่ยังไม่มีสายงาน';
        }

        return 'เฉพาะโรงพยาบาลใน '.$route->routeRegionLabel().' ที่ยังไม่มีสายงาน';
    }

    /**
     * @return Collection<int, Factory>
     */
    public function assignableFactories(ParentZone $route): Collection
    {
        $this->assertRoute($route);

        return $this->assignableFactoryQuery($route)
            ->orderBy('shot_name')
            ->get(['id', 'shot_name', 'factory_code', 'parent_zone_id']);
    }

    /**
     * โรงพยาบาลที่แสดงบนหน้าสายงาน — ตามสายที่ตั้งในข้อมูล รพ. + รพ.ในจังหวัดของสายที่ยังผูกแค่ภูมิภาค
     *
     * @return Collection<int, Hospital>
     */
    public function displayedHospitals(ParentZone $route): Collection
    {
        $this->assertRoute($route);

        if ($this->routeProvinceRecords($route)->isNotEmpty()) {
            return $this->filterHospitalsByRouteProvinces(
                $route,
                $this->assignableHospitalQuery($route)
                    ->with('parentZone:id,parent_id,parent_zone_code,parent_zone_name')
                    ->orderBy('hospital_name')
                    ->get()
            );
        }

        return Hospital::query()
            ->where('inactive', 0)
            ->where('parent_zone_id', $route->id)
            ->with('parentZone:id,parent_id,parent_zone_code,parent_zone_name')
            ->orderBy('hospital_name')
            ->get();
    }

    /**
     * โรงกำจัดที่แสดงบนหน้าสายงาน — ตามภูมิภาคที่ตั้งในข้อมูลโรงกำจัด หรือผูกสายนี้โดยตรง (เหมือนรถ)
     *
     * @return Collection<int, Factory>
     */
    public function displayedFactories(ParentZone $route): Collection
    {
        $this->assertRoute($route);

        if ($this->regionIdForRoute($route) === null) {
            return Factory::query()
                ->where('inactive', 0)
                ->where('parent_zone_id', $route->id)
                ->with('parentZone:id,parent_id,parent_zone_code,parent_zone_name')
                ->orderBy('shot_name')
                ->get();
        }

        return $this->assignableFactoryQuery($route)
            ->with('parentZone:id,parent_id,parent_zone_code,parent_zone_name')
            ->orderBy('shot_name')
            ->get();
    }

    /**
     * @param  list<int>  $userIds
     */
    public function syncStaff(ParentZone $route, array $userIds): void
    {
        $this->assertRoute($route);

        $ids = $this->normalizeIds($userIds);
        if ($ids === []) {
            $route->users()->detach();

            return;
        }

        $validIds = User::query()->active()->whereIn('id', $ids)->pluck('id');
        if ($validIds->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'user_ids' => 'มีรายการผู้ใช้ที่ไม่ถูกต้องหรือไม่ได้ใช้งาน',
            ]);
        }

        $route->users()->sync($validIds->all());
    }

    /**
     * @param  list<int>  $hospitalIds
     */
    public function syncHospitals(ParentZone $route, array $hospitalIds): void
    {
        $this->assertRoute($route);

        $ids = $this->normalizeIds($hospitalIds);
        $allowed = $this->assignableHospitals($route)->pluck('id')->map(fn ($id) => (int) $id);
        $invalid = collect($ids)->diff($allowed);
        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'hospital_ids' => $this->routeProvinceRecords($route)->isNotEmpty()
                    ? 'มีโรงพยาบาลที่ไม่อยู่ในจังหวัดของสายงานหรือมีสายงานแล้ว'
                    : 'มีโรงพยาบาลที่ไม่อยู่ในภูมิภาคนี้หรือมีสายงานแล้ว',
            ]);
        }

        $regionId = $this->regionIdForRoute($route);
        $actorId = auth()->id() ?? 0;

        DB::transaction(function () use ($route, $ids, $regionId, $actorId): void {
            Hospital::query()
                ->where('parent_zone_id', $route->id)
                ->when($ids !== [], fn (Builder $q) => $q->whereNotIn('id', $ids))
                ->update([
                    'parent_zone_id' => $regionId,
                    'updated_at' => now(),
                    'updated_by' => $actorId,
                ]);

            if ($ids !== []) {
                Hospital::query()
                    ->whereIn('id', $ids)
                    ->update([
                        'parent_zone_id' => $route->id,
                        'updated_at' => now(),
                        'updated_by' => $actorId,
                    ]);
            }
        });
    }

    /**
     * @param  list<int>  $factoryIds
     */
    public function syncFactories(ParentZone $route, array $factoryIds): void
    {
        $this->assertRoute($route);

        $ids = $this->normalizeIds($factoryIds);
        $allowed = $this->assignableFactoryQuery($route)->pluck('id')->map(fn ($id) => (int) $id);
        $invalid = collect($ids)->diff($allowed);
        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'factory_ids' => 'มีโรงกำจัดที่ไม่อยู่ในภูมิภาคนี้หรือมีสายงานแล้ว',
            ]);
        }

        $regionId = $this->regionIdForRoute($route);
        $actorId = auth()->id() ?? 0;

        DB::transaction(function () use ($route, $ids, $regionId, $actorId): void {
            Factory::query()
                ->where('parent_zone_id', $route->id)
                ->when($ids !== [], fn (Builder $q) => $q->whereNotIn('id', $ids))
                ->update([
                    'parent_zone_id' => $regionId,
                    'updated_at' => now(),
                    'update_by' => $actorId,
                ]);

            if ($ids !== []) {
                Factory::query()
                    ->whereIn('id', $ids)
                    ->update([
                        'parent_zone_id' => $route->id,
                        'updated_at' => now(),
                        'update_by' => $actorId,
                    ]);
            }
        });
    }

    private function assertRoute(ParentZone $route): void
    {
        if (! $route->isRoute()) {
            throw ValidationException::withMessages([
                'route' => 'รายการนี้ไม่ใช่สายงาน',
            ]);
        }
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function normalizeIds(array $ids): array
    {
        return collect($ids)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function regionIdForRoute(ParentZone $route): ?int
    {
        if ($route->isAllRegionsRoute()) {
            return null;
        }

        $regionId = (int) ($route->parent_id ?? 0);

        return $regionId > 0 ? $regionId : null;
    }

    private function assignableHospitalQuery(ParentZone $route): Builder
    {
        $routeId = (int) $route->id;
        $regionId = $this->regionIdForRoute($route);

        $query = Hospital::query()->where('inactive', 0);

        if ($regionId !== null) {
            $query->where(function (Builder $q) use ($regionId, $routeId): void {
                $q->where('parent_zone_id', $regionId)
                    ->orWhere('parent_zone_id', $routeId);
            });
        } else {
            $query->where(function (Builder $q) use ($routeId): void {
                $q->where('parent_zone_id', $routeId)
                    ->orWhereNull('parent_zone_id')
                    ->orWhereHas('parentZone', fn (Builder $p) => $p->whereNull('parent_id')->where('applies_all_regions', false));
            });
        }

        return $query;
    }

    /**
     * @param  Collection<int, Hospital>  $hospitals
     * @return Collection<int, Hospital>
     */
    private function filterHospitalsByRouteProvinces(ParentZone $route, Collection $hospitals): Collection
    {
        $provinces = $this->routeProvinceRecords($route);
        if ($provinces->isEmpty()) {
            return $hospitals;
        }

        $routeId = (int) $route->id;
        $allowedProvinces = $this->normalizedProvinceNames($provinces);

        return $hospitals->filter(function (Hospital $hospital) use ($routeId, $allowedProvinces): bool {
            if ((int) $hospital->parent_zone_id === $routeId) {
                return true;
            }

            $match = $this->regionAssigner->resolve($hospital);
            $province = trim((string) ($match['province'] ?? ''));
            if ($province === '') {
                return false;
            }

            $normalized = ThailandProvinceRegionMapper::normalizeProvinceName($province);

            return in_array($normalized, $allowedProvinces, true);
        })->values();
    }

    /**
     * @return Collection<int, ThailandProvince>
     */
    private function routeProvinceRecords(ParentZone $route): Collection
    {
        $route->loadMissing('thailandProvinces');

        return $route->thailandProvinces
            ->filter(fn (ThailandProvince $province) => ! $province->inactive)
            ->values();
    }

    /**
     * @param  Collection<int, ThailandProvince>  $provinces
     * @return list<string>
     */
    private function normalizedProvinceNames(Collection $provinces): array
    {
        return $provinces
            ->flatMap(function (ThailandProvince $province): array {
                $names = array_filter([
                    $province->name_th,
                    ...$province->aliasList(),
                ], fn ($name) => is_string($name) && trim($name) !== '');

                return array_map(
                    fn (string $name) => ThailandProvinceRegionMapper::normalizeProvinceName($name),
                    $names
                );
            })
            ->unique()
            ->values()
            ->all();
    }

    private function assignableFactoryQuery(ParentZone $route): Builder
    {
        $routeId = (int) $route->id;
        $regionId = $this->regionIdForRoute($route);

        $query = Factory::query()->where('inactive', 0);

        if ($regionId !== null) {
            $query->where(function (Builder $q) use ($regionId, $routeId): void {
                $q->where('parent_zone_id', $routeId)
                    ->orWhere('parent_zone_id', $regionId)
                    ->orWhereHas('regions', fn (Builder $r) => $r->where('tb_parent_zone.id', $regionId));
            });
        } else {
            $query->where(function (Builder $q) use ($routeId): void {
                $q->where('parent_zone_id', $routeId)
                    ->orWhereNull('parent_zone_id')
                    ->orWhereHas('parentZone', fn (Builder $p) => $p->whereNull('parent_id')->where('applies_all_regions', false));
            });
        }

        return $query;
    }
}
