<?php

namespace App\Services;

use App\Support\GeoDistance;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TrackRouteEstimateService
{
    /**
     * @return array{
     *     distance_km: ?float,
     *     eta_minutes: ?int,
     *     eta_label: ?string,
     *     route: ?array{coordinates: list<array{0: float, 1: float}>, distance_km: float, duration_minutes: int, source: string}
     * }
     */
    public function estimate(?float $driverLat, ?float $driverLng, ?float $destLat, ?float $destLng): array
    {
        if ($driverLat === null || $driverLng === null || $destLat === null || $destLng === null) {
            return [
                'distance_km' => null,
                'eta_minutes' => null,
                'eta_label' => null,
                'route' => null,
            ];
        }

        $straightKm = GeoDistance::haversineKm($driverLat, $driverLng, $destLat, $destLng);
        $route = $this->fetchDrivingRoute($driverLat, $driverLng, $destLat, $destLng);

        if ($route !== null) {
            $etaMinutes = max(1, (int) round($route['duration_minutes']));

            return [
                'distance_km' => round($route['distance_km'], 1),
                'eta_minutes' => $etaMinutes,
                'eta_label' => $this->formatEtaLabel($etaMinutes),
                'route' => [
                    'coordinates' => $route['coordinates'],
                    'distance_km' => $route['distance_km'],
                    'duration_minutes' => $etaMinutes,
                    'source' => 'osrm',
                ],
            ];
        }

        $etaMinutes = $this->etaMinutesFromDistanceKm($straightKm);

        return [
            'distance_km' => round($straightKm, 1),
            'eta_minutes' => $etaMinutes,
            'eta_label' => $this->formatEtaLabel($etaMinutes),
            'route' => [
                'coordinates' => [
                    [$driverLat, $driverLng],
                    [$destLat, $destLng],
                ],
                'distance_km' => $straightKm,
                'duration_minutes' => $etaMinutes,
                'source' => 'straight',
            ],
        ];
    }

    /**
     * @return ?array{coordinates: list<array{0: float, 1: float}>, distance_km: float, duration_minutes: float}
     */
    private function fetchDrivingRoute(float $lat1, float $lng1, float $lat2, float $lng2): ?array
    {
        if (! config('line.track.route_enabled', true)) {
            return null;
        }

        $cacheKey = sprintf(
            'track_route:%.5f,%.5f:%.5f,%.5f',
            $lat1,
            $lng1,
            $lat2,
            $lng2
        );

        return Cache::remember($cacheKey, (int) config('line.track.route_cache_seconds', 90), function () use ($lat1, $lng1, $lat2, $lng2) {
            $base = rtrim((string) config('line.track.osrm_url', 'https://router.project-osrm.org'), '/');
            $url = sprintf(
                '%s/route/v1/driving/%s,%s;%s,%s',
                $base,
                $lng1,
                $lat1,
                $lng2,
                $lat2
            );

            try {
                $response = Http::timeout((int) config('line.track.osrm_timeout_seconds', 4))
                    ->get($url, [
                        'overview' => 'full',
                        'geometries' => 'geojson',
                        'steps' => 'false',
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $route = $response->json('routes.0');
                $geometry = $route['geometry']['coordinates'] ?? null;
                if (! is_array($geometry) || $geometry === []) {
                    return null;
                }

                $coordinates = [];
                foreach ($geometry as $point) {
                    if (! is_array($point) || count($point) < 2) {
                        continue;
                    }
                    $coordinates[] = [(float) $point[1], (float) $point[0]];
                }

                if ($coordinates === []) {
                    return null;
                }

                return [
                    'coordinates' => $coordinates,
                    'distance_km' => ((float) ($route['distance'] ?? 0)) / 1000,
                    'duration_minutes' => ((float) ($route['duration'] ?? 0)) / 60,
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    private function etaMinutesFromDistanceKm(float $distanceKm): int
    {
        $speed = max(5.0, (float) config('line.track.eta_avg_speed_kmh', 28));

        return max(1, (int) round(($distanceKm / $speed) * 60));
    }

    public function formatEtaLabel(int $minutes): string
    {
        if ($minutes < 60) {
            return 'ประมาณ '.$minutes.' นาที';
        }

        $hours = intdiv($minutes, 60);
        $remain = $minutes % 60;

        return $remain > 0
            ? 'ประมาณ '.$hours.' ชม. '.$remain.' นาที'
            : 'ประมาณ '.$hours.' ชม.';
    }
}
