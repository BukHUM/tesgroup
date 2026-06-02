<?php

namespace App\Support;

/**
 * แปลง latitude/longitude จากฐานข้อมูล (รองรับ comma ท้ายค่า และค่ารวม "lat, lng" ในช่องเดียว)
 */
class CoordinateParser
{
    /**
     * @return array{lat: float, lng: float}|null
     */
    public static function parsePair(?string $latitude, ?string $longitude): ?array
    {
        $latRaw = trim((string) ($latitude ?? ''));
        $lngRaw = trim((string) ($longitude ?? ''));

        if ($latRaw === '' && $lngRaw === '') {
            return null;
        }

        if ($latRaw !== '' && (str_contains($latRaw, ',') || ! is_numeric(self::stripComma($latRaw)))) {
            $fromLat = self::extractPairFromCombined($latRaw);
            if ($fromLat !== null) {
                return $fromLat;
            }
        }

        if ($lngRaw !== '' && (str_contains($lngRaw, ',') || ! is_numeric(self::stripComma($lngRaw)))) {
            $fromLng = self::extractPairFromCombined($lngRaw);
            if ($fromLng !== null) {
                return $fromLng;
            }
        }

        $lat = self::toFloat($latRaw);
        $lng = self::toFloat($lngRaw);

        if ($lat === null || $lng === null) {
            return null;
        }

        return self::validateThailandPair($lat, $lng);
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private static function extractPairFromCombined(string $raw): ?array
    {
        if (preg_match('/(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/', $raw, $m)) {
            return self::validateThailandPair((float) $m[1], (float) $m[2]);
        }

        return null;
    }

    private static function stripComma(string $raw): string
    {
        return trim($raw, " \t\n\r\0\x0B,");
    }

    private static function toFloat(string $raw): ?float
    {
        $clean = self::stripComma($raw);
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        return (float) $clean;
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private static function validateThailandPair(float $lat, float $lng): ?array
    {
        if ($lat === 0.0 && $lng === 0.0) {
            return null;
        }

        if ($lat > 50 && $lng <= 30) {
            [$lat, $lng] = [$lng, $lat];
        }

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return ['lat' => $lat, 'lng' => $lng];
    }
}
