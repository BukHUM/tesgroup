<?php

namespace App\Services;

/**
 * แมปพิกัด (lat/lng) → จังหวัดไทย ด้วย polygon offline (ไม่เรียก API)
 */
class ThailandProvinceGeoLookup
{
    /** @var list<array{name_th: string, min_lat: float, max_lat: float, min_lng: float, max_lng: float, center_lat: float, center_lng: float, rings: list<list<array{0: float, 1: float}>>}>|null */
    private static ?array $provinces = null;

    public function isAvailable(): bool
    {
        return is_readable($this->geoJsonPath());
    }

    /**
     * @return string|null ชื่อจังหวัดไทย (point-in-polygon เท่านั้น)
     */
    public function provinceAt(float $latitude, float $longitude): ?string
    {
        $resolved = $this->resolveProvince($latitude, $longitude, false);

        return $resolved['province'] ?? null;
    }

    /**
     * @return array{province: string, match: 'polygon'|'nearest'}|null
     */
    public function resolveProvince(float $latitude, float $longitude, bool $allowNearest = true): ?array
    {
        if (! $this->isValidCoordinate($latitude, $longitude)) {
            return null;
        }

        $this->loadProvinces();

        if (self::$provinces === null || self::$provinces === []) {
            return null;
        }

        foreach (self::$provinces as $province) {
            if ($latitude < $province['min_lat'] || $latitude > $province['max_lat']
                || $longitude < $province['min_lng'] || $longitude > $province['max_lng']) {
                continue;
            }

            foreach ($province['rings'] as $ring) {
                if ($this->pointInRing($longitude, $latitude, $ring)) {
                    return ['province' => $province['name_th'], 'match' => 'polygon'];
                }
            }
        }

        if (! $allowNearest) {
            return null;
        }

        $maxKm = (float) config('thailand_provinces.geo_nearest_fallback_km', 35);
        if ($maxKm <= 0) {
            return null;
        }

        $nearest = $this->nearestProvinceWithinKm($latitude, $longitude, $maxKm);

        if ($nearest === null) {
            return null;
        }

        return ['province' => $nearest, 'match' => 'nearest'];
    }

    public static function resetCache(): void
    {
        self::$provinces = null;
    }

    private function geoJsonPath(): string
    {
        return (string) config(
            'thailand_provinces.geojson_path',
            database_path('data/thailand_provinces.geojson')
        );
    }

    private function isValidCoordinate(float $latitude, float $longitude): bool
    {
        if ($latitude === 0.0 && $longitude === 0.0) {
            return false;
        }

        $bounds = config('thailand_provinces.geo_bounds', [
            'min_lat' => 5.0,
            'max_lat' => 20.5,
            'min_lng' => 97.0,
            'max_lng' => 105.8,
        ]);

        return $latitude >= (float) $bounds['min_lat']
            && $latitude <= (float) $bounds['max_lat']
            && $longitude >= (float) $bounds['min_lng']
            && $longitude <= (float) $bounds['max_lng'];
    }

    private function loadProvinces(): void
    {
        if (self::$provinces !== null) {
            return;
        }

        self::$provinces = [];

        if (! $this->isAvailable()) {
            return;
        }

        $raw = json_decode((string) file_get_contents($this->geoJsonPath()), true);
        if (! is_array($raw) || ! isset($raw['features']) || ! is_array($raw['features'])) {
            return;
        }

        $nameMap = config('thailand_province_geo_names', []);
        $knownProvinces = array_fill_keys(array_keys(config('thailand_provinces.province_to_region', [])), true);

        foreach ($raw['features'] as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $geoName = (string) ($feature['properties']['name'] ?? '');
            $nameTh = $nameMap[$geoName] ?? null;
            if ($nameTh === null || ! isset($knownProvinces[$nameTh])) {
                continue;
            }

            $rings = $this->extractRings($feature['geometry'] ?? null);
            if ($rings === []) {
                continue;
            }

            $minLat = INF;
            $maxLat = -INF;
            $minLng = INF;
            $maxLng = -INF;

            foreach ($rings as $ring) {
                foreach ($ring as $point) {
                    $lng = $point[0];
                    $lat = $point[1];
                    $minLat = min($minLat, $lat);
                    $maxLat = max($maxLat, $lat);
                    $minLng = min($minLng, $lng);
                    $maxLng = max($maxLng, $lng);
                }
            }

            self::$provinces[] = [
                'name_th' => $nameTh,
                'min_lat' => $minLat,
                'max_lat' => $maxLat,
                'min_lng' => $minLng,
                'max_lng' => $maxLng,
                'center_lat' => ($minLat + $maxLat) / 2,
                'center_lng' => ($minLng + $maxLng) / 2,
                'rings' => $rings,
            ];
        }
    }

    private function nearestProvinceWithinKm(float $latitude, float $longitude, float $maxKm): ?string
    {
        $bestName = null;
        $bestKm = INF;

        foreach (self::$provinces ?? [] as $province) {
            $km = $this->haversineKm(
                $latitude,
                $longitude,
                $province['center_lat'],
                $province['center_lng'],
            );

            if ($km < $bestKm) {
                $bestKm = $km;
                $bestName = $province['name_th'];
            }
        }

        if ($bestName === null || $bestKm > $maxKm) {
            return null;
        }

        return $bestName;
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * @return list<list<array{0: float, 1: float}>>
     */
    private function extractRings(mixed $geometry): array
    {
        if (! is_array($geometry)) {
            return [];
        }

        $type = $geometry['type'] ?? '';
        $coordinates = $geometry['coordinates'] ?? null;

        if (! is_array($coordinates)) {
            return [];
        }

        if ($type === 'Polygon') {
            $outer = $coordinates[0] ?? null;

            return is_array($outer) ? [$this->normalizeRing($outer)] : [];
        }

        if ($type === 'MultiPolygon') {
            $rings = [];
            foreach ($coordinates as $polygon) {
                if (! is_array($polygon)) {
                    continue;
                }
                $outer = $polygon[0] ?? null;
                if (is_array($outer)) {
                    $rings[] = $this->normalizeRing($outer);
                }
            }

            return $rings;
        }

        return [];
    }

    /**
     * @return list<array{0: float, 1: float}>
     */
    private function normalizeRing(array $ring): array
    {
        $normalized = [];
        foreach ($ring as $point) {
            if (! is_array($point) || count($point) < 2) {
                continue;
            }
            $normalized[] = [(float) $point[0], (float) $point[1]];
        }

        return $normalized;
    }

    /**
     * Ray casting — $x = longitude, $y = latitude
     *
     * @param  list<array{0: float, 1: float}>  $ring
     */
    private function pointInRing(float $x, float $y, array $ring): bool
    {
        $inside = false;
        $count = count($ring);
        if ($count < 3) {
            return false;
        }

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = $ring[$i][0];
            $yi = $ring[$i][1];
            $xj = $ring[$j][0];
            $yj = $ring[$j][1];

            $intersect = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi);

            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
