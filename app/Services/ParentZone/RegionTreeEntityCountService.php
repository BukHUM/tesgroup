<?php

namespace App\Services\ParentZone;

use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Services\HospitalRegionAssignerService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * นับ รพ./โรงกำจัด ต่อภูมิภาค — แต่ละรายการนับได้ครั้งเดียว
 * 1) parent_zone (สายงาน → ภูมิภาค หรือผูกภูมิภาคโดยตรง)
 * 2) ถ้ายังระบุไม่ได้ (ไม่มี zone / สายทุกภูมิภาค) → อนุมานจากชื่อ/ที่อยู่/พิกัด
 */
class RegionTreeEntityCountService
{
    private ?Collection $regionIdsByCode = null;

    public function __construct(
        private readonly HospitalRegionAssignerService $regionAssigner,
    ) {}

    /** @var array<int, int>|null */
    private ?array $hospitalCountsByRegionId = null;

    /** @var array<int, int>|null */
    private ?array $factoryCountsByRegionId = null;

    /**
     * @return array<int, int> region_id => count
     */
    public function hospitalCountsByRegionId(): array
    {
        return $this->hospitalCountsByRegionId ??= $this->mergeRegionCounts(
            $this->entityCountsFromParentZone('tb_hospital'),
            $this->hospitalCountsFromGeoFallback(),
        );
    }

    /**
     * @return array<int, int> region_id => count
     */
    public function factoryCountsByRegionId(): array
    {
        return $this->factoryCountsByRegionId ??= $this->mergeRegionCounts(
            $this->entityCountsFromParentZone('tb_factory'),
            $this->factoryCountsFromGeoFallback(),
        );
    }

    public function attachHospitalAndFactoryCounts(Collection $regions): Collection
    {
        $hospitalCounts = $this->hospitalCountsByRegionId();
        $factoryCounts = $this->factoryCountsByRegionId();

        return $regions->each(function (ParentZone $region) use ($hospitalCounts, $factoryCounts) {
            $region->setAttribute('hospitals_count', $hospitalCounts[$region->id] ?? 0);
            $region->setAttribute('factories_count', $factoryCounts[$region->id] ?? 0);
        });
    }

    public function hospitalCountForRegion(int $regionId): int
    {
        return $this->hospitalCountsByRegionId()[$regionId] ?? 0;
    }

    public function factoryCountForRegion(int $regionId): int
    {
        return $this->factoryCountsByRegionId()[$regionId] ?? 0;
    }

    /**
     * @param  array<int, int>  $fromZone
     * @param  array<int, int>  $fromGeo
     * @return array<int, int>
     */
    private function mergeRegionCounts(array $fromZone, array $fromGeo): array
    {
        $counts = $this->emptyRegionCountMap();

        foreach ([$fromZone, $fromGeo] as $bucket) {
            foreach ($bucket as $regionId => $count) {
                if (array_key_exists($regionId, $counts)) {
                    $counts[$regionId] += (int) $count;
                }
            }
        }

        return $counts;
    }

    /**
     * @return array<int, int>
     */
    private function emptyRegionCountMap(): array
    {
        return ParentZone::regions()
            ->pluck('id')
            ->mapWithKeys(fn (int $id) => [$id => 0])
            ->all();
    }

    private function regionIdsByCode(): Collection
    {
        return $this->regionIdsByCode ??= ParentZone::regions()->pluck('id', 'parent_zone_code');
    }

    /**
     * @return array<int, int>
     */
    private function entityCountsFromParentZone(string $table): array
    {
        $rows = DB::table("{$table} as entity")
            ->join('tb_parent_zone as pz', 'entity.parent_zone_id', '=', 'pz.id')
            ->where('entity.inactive', 0)
            ->where('pz.applies_all_regions', false)
            ->groupBy('region_id')
            ->selectRaw('COALESCE(pz.parent_id, pz.id) as region_id, COUNT(*) as aggregate')
            ->pluck('aggregate', 'region_id');

        return $rows->map(fn ($count) => (int) $count)->all();
    }

    /**
     * @return array<int, int>
     */
    private function hospitalCountsFromGeoFallback(): array
    {
        $counts = [];
        $regionsByCode = $this->regionIdsByCode();

        Hospital::query()
            ->active()
            ->where(function ($query) {
                $query->whereNull('parent_zone_id')
                    ->orWhereHas('parentZone', fn ($zoneQuery) => $zoneQuery->where('applies_all_regions', true));
            })
            ->select(['id', 'hospital_name', 'address', 'note', 'zone_id', 'latitude', 'longitude', 'parent_zone_id'])
            ->orderBy('id')
            ->chunkById(500, function ($hospitals) use (&$counts, $regionsByCode) {
                foreach ($hospitals as $hospital) {
                    $regionId = $this->regionAssigner->resolveRegionIdForHospital($hospital, $regionsByCode);
                    if ($regionId !== null) {
                        $counts[$regionId] = ($counts[$regionId] ?? 0) + 1;
                    }
                }
            });

        return $counts;
    }

    /**
     * @return array<int, int>
     */
    private function factoryCountsFromGeoFallback(): array
    {
        $counts = [];
        $regionsByCode = $this->regionIdsByCode();

        Factory::query()
            ->active()
            ->where(function ($query) {
                $query->whereNull('parent_zone_id')
                    ->orWhereHas('parentZone', fn ($zoneQuery) => $zoneQuery->where('applies_all_regions', true));
            })
            ->select(['id', 'full_name', 'shot_name', 'address', 'note', 'factory_code', 'latitude', 'longitude', 'parent_zone_id'])
            ->orderBy('id')
            ->chunkById(500, function ($factories) use (&$counts, $regionsByCode) {
                foreach ($factories as $factory) {
                    $regionId = $this->regionAssigner->resolveRegionIdForFactory($factory, $regionsByCode);
                    if ($regionId !== null) {
                        $counts[$regionId] = ($counts[$regionId] ?? 0) + 1;
                    }
                }
            });

        return $counts;
    }
}
