<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GooglePlacesSearchService
{
    public function isConfigured(): bool
    {
        return filled($this->apiKey());
    }

    public function apiKey(): ?string
    {
        $key = config('google_maps.places_api_key');

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * @return array{
     *     results: list<array{label: string, secondary: string|null, lat: string, lng: string}>,
     *     provider: 'google'|'osm'|'none'
     * }
     */
    /**
     * @param  'auto'|'google'|'osm'  $providerMode
     */
    public function search(string $query, int $limit = 8, string $providerMode = 'auto'): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return ['results' => [], 'provider' => 'none'];
        }

        $limit = min(max($limit, 1), 20);
        $providerMode = strtolower($providerMode);

        if ($providerMode === 'osm') {
            return [
                'results' => $this->searchNominatim($query, $limit),
                'provider' => 'osm',
            ];
        }

        if ($this->isConfigured()) {
            $results = $this->searchGoogle($query, $limit);
            if ($results !== []) {
                return ['results' => $results, 'provider' => 'google'];
            }
        }

        if ($providerMode === 'google') {
            return ['results' => [], 'provider' => 'none'];
        }

        return [
            'results' => $this->searchNominatim($query, $limit),
            'provider' => 'osm',
        ];
    }

    /**
     * Places API (New) ก่อน — ถ้าไม่ได้ใช้ Places API (Text Search) แบบเดิม
     *
     * @return list<array{label: string, secondary: string|null, lat: string, lng: string}>
     */
    private function searchGoogle(string $query, int $limit): array
    {
        try {
            $results = $this->searchGooglePlacesNew($query, $limit);
            if ($results !== []) {
                return $results;
            }
        } catch (\Throwable $e) {
            Log::info('Google Places API (New) skipped', [
                'message' => $e->getMessage(),
                'query' => $query,
            ]);
        }

        try {
            return $this->searchGooglePlacesLegacy($query, $limit);
        } catch (\Throwable $e) {
            Log::warning('Google Places legacy search failed', [
                'message' => $e->getMessage(),
                'query' => $query,
            ]);

            return [];
        }
    }

    /**
     * @return list<array{label: string, secondary: string|null, lat: string, lng: string}>
     */
    private function searchGooglePlacesNew(string $query, int $limit): array
    {
        $response = Http::withHeaders([
            'X-Goog-Api-Key' => $this->apiKey(),
            'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.location',
            'Content-Type' => 'application/json',
        ])->timeout(8)->post('https://places.googleapis.com/v1/places:searchText', [
            'textQuery' => $query,
            'languageCode' => config('google_maps.language', 'th'),
            'regionCode' => config('google_maps.region', 'TH'),
            'maxResultCount' => $limit,
        ]);

        if (! $response->successful()) {
            $message = (string) ($response->json('error.message') ?? $response->body());
            throw new \RuntimeException('Places API (New): '.$message);
        }

        $places = $response->json('places');
        if (! is_array($places)) {
            return [];
        }

        return $this->mapGooglePlaceRows($places, true);
    }

    /**
     * Places API แบบเดิม (Text Search) — มักเปิดใช้งานแล้วในโปรเจกต์ Google Cloud
     *
     * @return list<array{label: string, secondary: string|null, lat: string, lng: string}>
     */
    private function searchGooglePlacesLegacy(string $query, int $limit): array
    {
        $response = Http::timeout(8)->get('https://maps.googleapis.com/maps/api/place/textsearch/json', [
            'query' => $query,
            'key' => $this->apiKey(),
            'language' => config('google_maps.language', 'th'),
            'region' => strtolower((string) config('google_maps.region', 'TH')),
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Places Text Search HTTP '.$response->status());
        }

        $json = $response->json();
        $status = (string) ($json['status'] ?? 'UNKNOWN');

        if ($status === 'ZERO_RESULTS') {
            return [];
        }

        if ($status !== 'OK') {
            $detail = (string) ($json['error_message'] ?? $status);
            throw new \RuntimeException('Places Text Search: '.$detail);
        }

        $rows = array_slice(is_array($json['results'] ?? null) ? $json['results'] : [], 0, $limit);

        $results = [];
        foreach ($rows as $place) {
            if (! is_array($place)) {
                continue;
            }

            $lat = $place['geometry']['location']['lat'] ?? null;
            $lng = $place['geometry']['location']['lng'] ?? null;
            if ($lat === null || $lng === null) {
                continue;
            }

            $name = trim((string) ($place['name'] ?? ''));
            $address = trim((string) ($place['formatted_address'] ?? ''));
            $label = $name !== '' ? $name : $address;
            if ($label === '') {
                continue;
            }

            $results[] = [
                'label' => $label,
                'secondary' => ($name !== '' && $address !== '' && $address !== $name) ? $address : null,
                'lat' => (string) $lat,
                'lng' => (string) $lng,
            ];
        }

        return $results;
    }

    /**
     * @param  list<array<string, mixed>>  $places
     * @return list<array{label: string, secondary: string|null, lat: string, lng: string}>
     */
    private function mapGooglePlaceRows(array $places, bool $newApiShape): array
    {
        $results = [];
        foreach ($places as $place) {
            if (! is_array($place)) {
                continue;
            }

            if ($newApiShape) {
                $lat = $place['location']['latitude'] ?? null;
                $lng = $place['location']['longitude'] ?? null;
                $name = trim((string) ($place['displayName']['text'] ?? ''));
                $address = trim((string) ($place['formattedAddress'] ?? ''));
            } else {
                continue;
            }

            if ($lat === null || $lng === null) {
                continue;
            }

            $label = $name !== '' ? $name : $address;
            if ($label === '') {
                continue;
            }

            $results[] = [
                'label' => $label,
                'secondary' => ($name !== '' && $address !== '' && $address !== $name) ? $address : null,
                'lat' => (string) $lat,
                'lng' => (string) $lng,
            ];
        }

        return $results;
    }

    /**
     * @return list<array{label: string, secondary: string|null, lat: string, lng: string}>
     */
    private function searchNominatim(string $query, int $limit): array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'TESGroup/1.0 (hospital-location-picker; '.config('app.url').')',
                'Accept-Language' => 'th',
            ])->timeout(8)->get('https://nominatim.openstreetmap.org/search', [
                'format' => 'jsonv2',
                'q' => $query,
                'limit' => $limit,
                'countrycodes' => 'th',
            ]);

            if (! $response->successful()) {
                return [];
            }

            return collect($response->json())
                ->map(function (array $row) {
                    $lat = $row['lat'] ?? null;
                    $lng = $row['lon'] ?? null;
                    if ($lat === null || $lng === null) {
                        return null;
                    }

                    $label = (string) ($row['display_name'] ?? $row['name'] ?? '');

                    return [
                        'label' => $label,
                        'secondary' => null,
                        'lat' => (string) $lat,
                        'lng' => (string) $lng,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('Nominatim search failed', ['message' => $e->getMessage(), 'query' => $query]);

            return [];
        }
    }

    /**
     * Reverse geocode พิกัดเป็นที่อยู่ (Nominatim)
     */
    public function reverseGeocode(string $lat, string $lng): ?string
    {
        $latF = (float) $lat;
        $lngF = (float) $lng;
        if ($latF < -90 || $latF > 90 || $lngF < -180 || $lngF > 180) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'TESGroup/1.0 (hospital-address; '.config('app.url').')',
                'Accept-Language' => 'th',
            ])->timeout(8)->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'jsonv2',
                'lat' => $latF,
                'lon' => $lngF,
                'zoom' => 18,
                'addressdetails' => 1,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $row = $response->json();
            if (! is_array($row)) {
                return null;
            }

            $display = trim((string) ($row['display_name'] ?? ''));
            if ($display !== '') {
                return mb_strimwidth($display, 0, 500, '…');
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning('Nominatim reverse geocode failed', [
                'message' => $e->getMessage(),
                'lat' => $lat,
                'lng' => $lng,
            ]);

            return null;
        }
    }
}
