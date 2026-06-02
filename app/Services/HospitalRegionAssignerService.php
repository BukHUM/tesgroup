<?php

namespace App\Services;

use App\Models\Hospital;
use App\Support\ThailandProvinceRegionMapper;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HospitalRegionAssignerService
{
    /** @var array<string, string|null> */
    private array $reverseGeocodeCache = [];

    private int $geocodeHttpCalls = 0;

    /**
     * @return array{region_code: string, province: string, source: string}|null
     */
    public function resolve(Hospital $hospital, string $source = 'both', bool $useReverseGeocode = true): ?array
    {
        $source = strtolower($source);
        $textBlob = trim(implode("\n", array_filter([
            (string) $hospital->hospital_name,
            (string) $hospital->note,
            (string) $hospital->zone_id,
        ])));

        if (in_array($source, ['both', 'note', 'text'], true) && $textBlob !== '') {
            $province = ThailandProvinceRegionMapper::extractProvinceFromText($textBlob);
            $code = ThailandProvinceRegionMapper::regionCodeForProvince($province);
            if ($code !== null && $province !== null) {
                return [
                    'region_code' => $code,
                    'province' => $province,
                    'source' => 'text',
                ];
            }
        }

        if (in_array($source, ['both', 'coords'], true) && $useReverseGeocode && $hospital->hasCoordinates()) {
            $province = $this->provinceFromCoordinates(
                (string) $hospital->latitude,
                (string) $hospital->longitude
            );
            $code = ThailandProvinceRegionMapper::regionCodeForProvince($province);
            if ($code !== null && $province !== null) {
                return [
                    'region_code' => $code,
                    'province' => $province,
                    'source' => 'coords',
                ];
            }
        }

        return null;
    }

    public function provinceFromCoordinates(string $lat, string $lng): ?string
    {
        $latF = (float) $lat;
        $lngF = (float) $lng;
        if ($latF < -90 || $latF > 90 || $lngF < -180 || $lngF > 180) {
            return null;
        }

        $cacheKey = round($latF, 5).','.round($lngF, 5);
        if (array_key_exists($cacheKey, $this->reverseGeocodeCache)) {
            return $this->reverseGeocodeCache[$cacheKey];
        }

        $this->geocodeHttpCalls++;

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'TESGroup/1.0 (hospitals-assign-regions; '.config('app.url').')',
                'Accept-Language' => 'th',
            ])->timeout(10)->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'jsonv2',
                'lat' => $latF,
                'lon' => $lngF,
                'addressdetails' => 1,
            ]);

            if (! $response->successful()) {
                $this->reverseGeocodeCache[$cacheKey] = null;

                return null;
            }

            $address = $response->json('address');
            if (! is_array($address)) {
                $this->reverseGeocodeCache[$cacheKey] = null;

                return null;
            }

            $raw = $address['state']
                ?? $address['province']
                ?? $address['county']
                ?? $address['city']
                ?? null;

            $province = is_string($raw) && $raw !== ''
                ? ThailandProvinceRegionMapper::normalizeProvinceName($raw)
                : null;

            if ($province !== null && ThailandProvinceRegionMapper::regionCodeForProvince($province) === null) {
                $province = ThailandProvinceRegionMapper::extractProvinceFromText($raw) ?? $province;
            }

            $this->reverseGeocodeCache[$cacheKey] = $province;

            return $province;
        } catch (\Throwable $e) {
            Log::warning('Nominatim reverse geocode failed', [
                'message' => $e->getMessage(),
                'lat' => $lat,
                'lng' => $lng,
            ]);
            $this->reverseGeocodeCache[$cacheKey] = null;

            return null;
        }
    }

    public function clearGeocodeCache(): void
    {
        $this->reverseGeocodeCache = [];
    }

    public function pullGeocodeHttpCallCount(): int
    {
        $count = $this->geocodeHttpCalls;
        $this->geocodeHttpCalls = 0;

        return $count;
    }
}
