<?php

namespace App\Support;

class ThailandProvinceRegionMapper
{
    /** @var array<string, string>|null */
    private static ?array $aliases = null;

    /** @var array<string, string>|null */
    private static ?array $provinceToRegion = null;

    /** @var list<string>|null */
    private static ?array $provincesByLength = null;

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

        return null;
    }

    /**
     * @return array<string, string>
     */
    public static function aliases(): array
    {
        if (self::$aliases === null) {
            $raw = config('thailand_provinces.aliases', []);
            $map = [];
            foreach ($raw as $alias => $canonical) {
                $map[mb_strtolower((string) $alias)] = (string) $canonical;
                $map[(string) $alias] = (string) $canonical;
            }
            self::$aliases = $map;
        }

        return self::$aliases;
    }

    /**
     * @return array<string, string>
     */
    public static function provinceToRegion(): array
    {
        if (self::$provinceToRegion === null) {
            self::$provinceToRegion = config('thailand_provinces.province_to_region', []);
        }

        return self::$provinceToRegion;
    }

    /**
     * @return list<string>
     */
    public static function provincesByLength(): array
    {
        if (self::$provincesByLength === null) {
            $provinces = array_keys(self::provinceToRegion());
            usort($provinces, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));
            self::$provincesByLength = $provinces;
        }

        return self::$provincesByLength;
    }

    public static function resetCache(): void
    {
        self::$aliases = null;
        self::$provinceToRegion = null;
        self::$provincesByLength = null;
    }
}
