<?php

namespace App\Support;

use App\Models\ParentZone;
use Illuminate\Support\Collection;

/**
 * แมป zone_id เดิมใน tb_hospital (รหัสสาย TES) → สายงานใน tb_parent_zone ปัจจุบัน
 */
final class HospitalLegacyRouteMapper
{
    /** @var array<string, int>|null */
    private static ?array $routeMap = null;

    /**
     * แมปพิเศษเมื่อไม่มีสายตรงในระบบใหม่
     *
     * @var array<string, string>
     */
    private const ZONE_ALIASES = [
        '11.1' => '11',
        '14' => '14.1',
        '2' => '02',
        '7' => '07',
        '8' => '08',
        'สายคลินิก' => 'คลินิก',
    ];

    public static function routeIdForZoneId(?string $zoneId): ?int
    {
        $key = self::normalizeZoneId($zoneId);
        if ($key === null) {
            return null;
        }

        $map = self::routeMap();
        if (isset($map[$key])) {
            return $map[$key];
        }

        $alias = self::ZONE_ALIASES[$key] ?? null;
        if ($alias !== null && isset($map[$alias])) {
            return $map[$alias];
        }

        return null;
    }

    public static function normalizeZoneId(?string $zoneId): ?string
    {
        $z = trim((string) ($zoneId ?? ''));
        if ($z === '' || strtoupper($z) === 'NULL') {
            return null;
        }

        return $z;
    }

    /**
     * @return array<string, int> zone key => route parent_zone id
     */
    public static function routeMap(): array
    {
        if (self::$routeMap !== null) {
            return self::$routeMap;
        }

        $map = [];
        foreach (self::loadRoutes() as $route) {
            $key = self::zoneKeyFromRoute($route);
            if ($key !== '') {
                $map[$key] = (int) $route->id;
            }
        }

        self::$routeMap = $map;

        return $map;
    }

    /**
     * @return Collection<int, ParentZone>
     */
    private static function loadRoutes(): Collection
    {
        return ParentZone::query()
            ->routes()
            ->active()
            ->get(['id', 'parent_zone_code', 'parent_zone_name']);
    }

    private static function zoneKeyFromRoute(ParentZone $route): string
    {
        $code = trim((string) $route->parent_zone_code);
        if (preg_match('/^สาย\s*([0-9]+(?:\.[0-9]+)?)/u', $code, $m)) {
            return $m[1];
        }

        if ($code === 'คลินิก' || str_contains((string) $route->parent_zone_name, 'คลินิกทุกสาย')) {
            return 'คลินิก';
        }

        return $code;
    }
}
