<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\ParentZone;
use App\Models\ThailandProvince;
use App\Support\ThailandProvinceRegionMapper;
use Illuminate\Support\Facades\Cache;

class ThailandProvinceCatalog
{
    private const CACHE_KEY = 'thailand_province_catalog_maps';

    private const CACHE_SECONDS = 3600;

    /** @var array{region_codes_by_id: array<int, string>, provinces: list<array{id: int, name_th: string, region_code: string}>}|null */
    private static ?array $routeFormMemo = null;

    /**
     * @return array{
     *     province_to_region: array<string, string>,
     *     aliases: array<string, string>,
     *     provinces_by_length: list<string>,
     *     source: string,
     * }
     */
    public function maps(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, function () {
            if ($this->tableReady() && ThailandProvince::query()->active()->exists()) {
                return $this->mapsFromDatabase();
            }

            return $this->mapsFromConfig();
        });
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        self::$routeFormMemo = null;
        ThailandProvinceRegionMapper::resetCache();
    }

    /**
     * ซิงก์จาก config (ใช้หลัง deploy หรือปุ่มในหน้าตั้งค่า)
     */
    public function syncFromConfig(): int
    {
        $seeder = new \Database\Seeders\ThailandProvinceSeeder;
        $seeder->run();

        return ThailandProvince::query()->active()->count();
    }

    /**
     * @return array<string, string> region_code => ชื่อภาค
     */
    public function regionLabels(): array
    {
        if (! SchemaCache::hasTable('tb_parent_zone')) {
            return $this->defaultRegionLabels();
        }

        $labels = ParentZone::query()
            ->regions()
            ->active()
            ->whereIn('parent_zone_code', ParentZone::STANDARD_REGION_CODES)
            ->pluck('parent_zone_name', 'parent_zone_code')
            ->all();

        return $labels !== [] ? $labels : $this->defaultRegionLabels();
    }

    /**
     * @return array<string, string>
     */
    private function defaultRegionLabels(): array
    {
        return [
            'BANGKOK' => 'กรุงเทพและปริมณฑล',
            'CENTRAL' => 'ภาคกลาง',
            'NORTH' => 'ภาคเหนือ',
            'EAST' => 'ภาคตะวันออก',
            'WEST' => 'ภาคตะวันตก',
            'SOUTH' => 'ภาคใต้',
            'NORTHEAST' => 'ภาคตะวันออกเฉียงเหนือ',
        ];
    }

    /**
     * @return array{
     *     region_codes_by_id: array<int, string>,
     *     provinces: list<array{id: int, name_th: string, region_code: string}>,
     * }
     */
    public function provincesForRouteForm(): array
    {
        if (self::$routeFormMemo !== null) {
            return self::$routeFormMemo;
        }

        if (! $this->tableReady()) {
            return ['region_codes_by_id' => [], 'provinces' => []];
        }

        $regionCodesById = ParentZone::query()
            ->regions()
            ->active()
            ->whereNotNull('parent_zone_code')
            ->pluck('parent_zone_code', 'id')
            ->map(fn ($code) => (string) $code)
            ->all();

        $provinces = ThailandProvince::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name_th')
            ->get(['id', 'name_th', 'region_code'])
            ->map(fn (ThailandProvince $p) => [
                'id' => (int) $p->id,
                'name_th' => (string) $p->name_th,
                'region_code' => (string) $p->region_code,
            ])
            ->values()
            ->all();

        return self::$routeFormMemo = [
            'region_codes_by_id' => $regionCodesById,
            'provinces' => $provinces,
        ];
    }

    public function provinceIdForRegionName(string $regionCode, string $nameTh): ?int
    {
        $nameTh = trim($nameTh);
        if ($regionCode === '' || $nameTh === '') {
            return null;
        }

        foreach ($this->provincesForRouteForm()['provinces'] as $province) {
            if ($province['region_code'] === $regionCode && $province['name_th'] === $nameTh) {
                return $province['id'];
            }
        }

        return null;
    }

    private function tableReady(): bool
    {
        return SchemaCache::hasTable('tb_thailand_province');
    }

    /**
     * @return array{province_to_region: array<string, string>, aliases: array<string, string>, provinces_by_length: list<string>, source: string}
     */
    private function mapsFromDatabase(): array
    {
        $provinceToRegion = [];
        $aliases = [];

        $rows = ThailandProvince::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name_th')
            ->get();

        foreach ($rows as $row) {
            $provinceToRegion[$row->name_th] = $row->region_code;
            foreach ($row->aliasList() as $alias) {
                $aliases[mb_strtolower($alias)] = $row->name_th;
                $aliases[$alias] = $row->name_th;
            }
        }

        $provinces = array_keys($provinceToRegion);
        usort($provinces, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

        return [
            'province_to_region' => $provinceToRegion,
            'aliases' => $aliases,
            'provinces_by_length' => $provinces,
            'source' => 'database',
        ];
    }

    /**
     * @return array{province_to_region: array<string, string>, aliases: array<string, string>, provinces_by_length: list<string>, source: string}
     */
    private function mapsFromConfig(): array
    {
        $provinceToRegion = config('thailand_provinces.province_to_region', []);
        $rawAliases = config('thailand_provinces.aliases', []);
        $aliases = [];
        foreach ($rawAliases as $alias => $canonical) {
            $aliases[mb_strtolower((string) $alias)] = (string) $canonical;
            $aliases[(string) $alias] = (string) $canonical;
        }

        $provinces = array_keys($provinceToRegion);
        usort($provinces, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

        return [
            'province_to_region' => $provinceToRegion,
            'aliases' => $aliases,
            'provinces_by_length' => $provinces,
            'source' => 'config',
        ];
    }
}
