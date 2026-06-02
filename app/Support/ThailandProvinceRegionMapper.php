<?php

namespace App\Support;

use App\Services\ThailandProvinceCatalog;

class ThailandProvinceRegionMapper
{
    /** @var array<string, string>|null */
    private static ?array $aliases = null;

    /** @var array<string, string>|null */
    private static ?array $provinceToRegion = null;

    /** @var list<string>|null */
    private static ?array $provincesByLength = null;

    /** @var list<array{0: string, 1: string}>|null city, province */
    private static ?array $citiesByLength = null;

    public static function normalizeProvinceName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\s+/u', '', $name) ?? $name;
        $name = preg_replace('/^จังหวัด/u', '', $name) ?? $name;
        $name = preg_replace('/^จ\./u', '', $name) ?? $name;

        $aliases = self::aliases();
        $key = mb_strtolower($name);

        return $aliases[$key] ?? $aliases[$name] ?? $name;
    }

    public static function regionCodeForProvince(?string $province): ?string
    {
        if ($province === null || trim($province) === '') {
            return null;
        }

        $normalized = self::normalizeProvinceName($province);

        return self::provinceToRegion()[$normalized] ?? null;
    }

    /**
     * ดึงชื่อจังหวัดจากข้อความ (note / ชื่อ / ที่อยู่)
     */
    public static function extractProvinceFromText(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        if (preg_match('/(?:จังหวัด|จ\.)\s*([ก-๙a-zA-Z]+)/u', $text, $m)) {
            $candidate = self::normalizeProvinceName($m[1]);
            if (self::regionCodeForProvince($candidate) !== null) {
                return $candidate;
            }
        }

        foreach (self::provincesByLength() as $province) {
            if (mb_strpos($text, $province) !== false) {
                return $province;
            }
        }

        foreach (self::citiesByLength() as [$city, $province]) {
            if (mb_strpos($text, $city) !== false) {
                return $province;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public static function aliases(): array
    {
        if (self::$aliases === null) {
            self::$aliases = app(ThailandProvinceCatalog::class)->maps()['aliases'];
        }

        return self::$aliases;
    }

    /**
     * @return array<string, string>
     */
    public static function provinceToRegion(): array
    {
        if (self::$provinceToRegion === null) {
            self::$provinceToRegion = app(ThailandProvinceCatalog::class)->maps()['province_to_region'];
        }

        return self::$provinceToRegion;
    }

    /**
     * @return list<string>
     */
    public static function provincesByLength(): array
    {
        if (self::$provincesByLength === null) {
            self::$provincesByLength = app(ThailandProvinceCatalog::class)->maps()['provinces_by_length'];
        }

        return self::$provincesByLength;
    }

    public static function dataSource(): string
    {
        return app(ThailandProvinceCatalog::class)->maps()['source'];
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private static function citiesByLength(): array
    {
        if (self::$citiesByLength === null) {
            $map = config('thailand_provinces.city_to_province', []);
            $pairs = [];
            foreach ($map as $city => $province) {
                $pairs[] = [(string) $city, (string) $province];
            }
            usort($pairs, fn (array $a, array $b): int => mb_strlen($b[0]) <=> mb_strlen($a[0]));
            self::$citiesByLength = $pairs;
        }

        return self::$citiesByLength;
    }

    public static function resetCache(): void
    {
        self::$aliases = null;
        self::$provinceToRegion = null;
        self::$provincesByLength = null;
        self::$citiesByLength = null;
    }
}
