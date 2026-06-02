<?php

namespace App\Services;

use App\Models\Hospital;

class HospitalCoordinateFillService
{
    private const THAILAND_LAT_MIN = 5.0;

    private const THAILAND_LAT_MAX = 21.0;

    private const THAILAND_LNG_MIN = 97.0;

    private const THAILAND_LNG_MAX = 106.5;

    public function __construct(
        private readonly GooglePlacesSearchService $placesSearch,
    ) {}

    public function buildSearchQuery(Hospital $hospital): string
    {
        $parts = [];

        $name = trim((string) $hospital->hospital_name);
        if ($name !== '') {
            $parts[] = $name;
        }

        $note = trim((string) $hospital->note);
        if ($note !== '') {
            $snippet = preg_replace('/\s+/u', ' ', $note) ?? $note;
            $parts[] = mb_strimwidth($snippet, 0, 120, '…');
        }

        $code = trim((string) $hospital->hospital_code);
        if ($code !== '' && mb_strlen($name) < 8) {
            $parts[] = $code;
        }

        $query = trim(implode(' ', $parts));
        if ($query === '') {
            return '';
        }

        if (mb_stripos($query, 'ประเทศไทย') === false && mb_stripos($query, 'thailand') === false) {
            $query .= ' ประเทศไทย';
        }

        return mb_strimwidth($query, 0, 200, '…');
    }

    /**
     * @return array{lat: string, lng: string, label: string, address: string, provider: string, query: string}|null
     */
    public function resolveCoordinates(Hospital $hospital, string $providerPreference = 'auto'): ?array
    {
        $query = $this->buildSearchQuery($hospital);
        if ($query === '') {
            return null;
        }

        $mode = match (strtolower($providerPreference)) {
            'google' => 'google',
            'osm', 'nominatim' => 'osm',
            default => 'auto',
        };

        $payload = $this->placesSearch->search($query, 3, $mode);
        $results = $payload['results'] ?? [];
        $usedProvider = (string) ($payload['provider'] ?? 'none');

        foreach ($results as $row) {
            $normalized = $this->normalizePair($row['lat'] ?? '', $row['lng'] ?? '');
            if ($normalized === null) {
                continue;
            }
            if (! $this->isWithinThailand($normalized['lat'], $normalized['lng'])) {
                continue;
            }

            return [
                'lat' => $normalized['lat'],
                'lng' => $normalized['lng'],
                'label' => (string) ($row['label'] ?? ''),
                'address' => $this->addressFromSearchRow($row),
                'provider' => $usedProvider,
                'query' => $query,
            ];
        }

        return null;
    }

    /**
     * @param  array{label?: string, secondary?: string|null}  $row
     */
    public function addressFromSearchRow(array $row): string
    {
        $secondary = trim((string) ($row['secondary'] ?? ''));
        $label = trim((string) ($row['label'] ?? ''));
        $address = $secondary !== '' ? $secondary : $label;

        return $address !== '' ? mb_strimwidth($address, 0, 500, '…') : '';
    }

    /**
     * @return array{lat: string, lng: string}|null
     */
    public function normalizePair(string $lat, string $lng): ?array
    {
        $latF = (float) $lat;
        $lngF = (float) $lng;
        if ($latF < -90 || $latF > 90 || $lngF < -180 || $lngF > 180) {
            return null;
        }

        return [
            'lat' => $this->formatCoord($latF),
            'lng' => $this->formatCoord($lngF),
        ];
    }

    public function isWithinThailand(string $lat, string $lng): bool
    {
        $latF = (float) $lat;
        $lngF = (float) $lng;

        return $latF >= self::THAILAND_LAT_MIN
            && $latF <= self::THAILAND_LAT_MAX
            && $lngF >= self::THAILAND_LNG_MIN
            && $lngF <= self::THAILAND_LNG_MAX;
    }

    private function formatCoord(float $value): string
    {
        $s = (string) $value;
        $s = preg_replace('/(\.\d*?[1-9])0+$/', '$1', $s) ?? $s;
        $s = preg_replace('/\.0+$/', '', $s) ?? $s;

        return $s;
    }
}
