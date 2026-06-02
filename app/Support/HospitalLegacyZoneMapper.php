<?php

namespace App\Support;

class HospitalLegacyZoneMapper
{
    public static function regionCodeForZoneId(?string $zoneId): ?string
    {
        $key = trim((string) ($zoneId ?? ''));
        if ($key === '') {
            return null;
        }

        $map = config('thailand_provinces.legacy_zone_id_to_region_code', []);

        return $map[$key] ?? null;
    }
}
