<?php

namespace App\Support;

final class GeoMaps
{
    /**
     * @return array{lat: float, lng: float}|null
     */
    public static function parsePair(mixed $lat, mixed $lng): ?array
    {
        $parsedLat = GeoDistance::parseCoordinate($lat);
        $parsedLng = GeoDistance::parseCoordinate($lng);

        if ($parsedLat === null || $parsedLng === null) {
            return null;
        }

        return ['lat' => $parsedLat, 'lng' => $parsedLng];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{lat: float, lng: float}|null
     */
    public static function fromInput(array $input): ?array
    {
        return self::parsePair(
            $input['lat'] ?? $input['latitude'] ?? null,
            $input['lng'] ?? $input['longitude'] ?? null,
        );
    }

    /**
     * @return array{lat: float, lng: float, label: string, maps_url: string}|null
     */
    public static function locationPayload(mixed $lat, mixed $lng): ?array
    {
        $pair = self::parsePair($lat, $lng);
        if ($pair === null) {
            return null;
        }

        $label = sprintf('%.5f, %.5f', $pair['lat'], $pair['lng']);

        return [
            'lat' => $pair['lat'],
            'lng' => $pair['lng'],
            'label' => $label,
            'maps_url' => 'https://www.google.com/maps?q='.rawurlencode($pair['lat'].','.$pair['lng']),
        ];
    }
}
