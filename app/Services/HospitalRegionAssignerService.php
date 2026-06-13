<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\Hospital;
use App\Support\CoordinateParser;
use App\Support\HospitalLegacyZoneMapper;
use App\Support\ThailandProvinceRegionMapper;
use Illuminate\Support\Collection;

/**
 * ระบุภูมิภาคจากข้อความ + พิกัด (แมปเขต offline) + รายการจังหวัดในระบบ
 */
class HospitalRegionAssignerService
{
    public function __construct(
        private readonly ThailandProvinceGeoLookup $geoLookup,
    ) {}

    /**
     * @return array{region_code: string, province: string, source: string}|null
     */
    public function resolve(Hospital $hospital): ?array
    {
        $fromText = $this->resolveFromText(trim(implode("\n", array_filter([
            (string) $hospital->hospital_name,
            (string) $hospital->address,
            (string) $hospital->note,
        ]))));

        if ($fromText !== null) {
            return $fromText;
        }

        $fromZone = $this->resolveFromLegacyZoneId(
            $hospital->zone_id !== null ? (string) $hospital->zone_id : null,
        );

        if ($fromZone !== null) {
            return $fromZone;
        }

        return $this->resolveFromCoordinates(
            $hospital->latitude !== null ? (string) $hospital->latitude : null,
            $hospital->longitude !== null ? (string) $hospital->longitude : null,
        );
    }

    public function resolveRegionIdForHospital(Hospital $hospital, ?Collection $regionsByCode = null): ?int
    {
        $fromZone = $hospital->resolvedRegionId();
        if ($fromZone !== null) {
            return $fromZone;
        }

        return $this->regionIdFromResolveMatch($this->resolve($hospital), $regionsByCode);
    }

    public function resolveRegionIdForFactory(Factory $factory, ?Collection $regionsByCode = null): ?int
    {
        $fromZone = $factory->resolvedRegionId();
        if ($fromZone !== null) {
            return $fromZone;
        }

        return $this->regionIdFromResolveMatch($this->resolveForFactory($factory), $regionsByCode);
    }

    /**
     * @param  array{region_code: string, province: string, source: string}|null  $match
     */
    private function regionIdFromResolveMatch(?array $match, ?Collection $regionsByCode = null): ?int
    {
        if ($match === null) {
            return null;
        }

        $map = $regionsByCode ?? \App\Models\ParentZone::regions()->pluck('id', 'parent_zone_code');
        $regionId = $map->get($match['region_code']);

        return $regionId !== null ? (int) $regionId : null;
    }

    /**
     * @return array{region_code: string, province: string, source: string}|null
     */
    public function resolveForFactory(Factory $factory): ?array
    {
        $fromText = $this->resolveFromText(trim(implode("\n", array_filter([
            (string) $factory->full_name,
            (string) $factory->shot_name,
            (string) $factory->address,
            (string) $factory->note,
            (string) $factory->factory_code,
        ]))));

        if ($fromText !== null) {
            return $fromText;
        }

        return $this->resolveFromCoordinates(
            $factory->latitude !== null ? (string) $factory->latitude : null,
            $factory->longitude !== null ? (string) $factory->longitude : null,
        );
    }

    /**
     * @return array{region_code: string, province: string, source: string}|null
     */
    public function resolveFromText(string $textBlob): ?array
    {
        if ($textBlob === '') {
            return null;
        }

        $province = ThailandProvinceRegionMapper::extractProvinceFromText($textBlob);
        $code = ThailandProvinceRegionMapper::regionCodeForProvince($province);

        if ($code === null || $province === null) {
            return null;
        }

        return [
            'region_code' => $code,
            'province' => $province,
            'source' => 'catalog',
        ];
    }

    /**
     * @return array{region_code: string, province: string, source: string}|null
     */
    public function resolveFromLegacyZoneId(?string $zoneId): ?array
    {
        $code = HospitalLegacyZoneMapper::regionCodeForZoneId($zoneId);
        if ($code === null) {
            return null;
        }

        return [
            'region_code' => $code,
            'province' => '',
            'source' => 'legacy_zone_id',
        ];
    }

    public function resolveFromCoordinates(?string $latitude, ?string $longitude): ?array
    {
        if (! $this->geoLookup->isAvailable()) {
            return null;
        }

        $parsed = CoordinateParser::parsePair($latitude, $longitude);
        if ($parsed === null) {
            return null;
        }

        $resolved = $this->geoLookup->resolveProvince($parsed['lat'], $parsed['lng']);
        $province = $resolved['province'] ?? null;
        $code = ThailandProvinceRegionMapper::regionCodeForProvince($province);

        if ($code === null || $province === null) {
            return null;
        }

        $source = ($resolved['match'] ?? 'polygon') === 'nearest'
            ? 'coordinates_nearest'
            : 'coordinates';

        return [
            'region_code' => $code,
            'province' => $province,
            'source' => $source,
        ];
    }

    /** @deprecated คงไว้เพื่อความเข้ากันได้ — ไม่เรียก API แล้ว */
    public function pullGeocodeHttpCallCount(): int
    {
        return 0;
    }

}
