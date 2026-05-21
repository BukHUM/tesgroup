<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

class HospitalCoordinates
{
    /**
     * @return array{lat: string, lng: string}|null
     */
    public static function parse(?string $input): ?array
    {
        if ($input === null || trim($input) === '') {
            return null;
        }

        $text = trim($input);

        $direct = self::parseCoordinateText($text);
        if ($direct !== null) {
            return $direct;
        }

        if (self::isGoogleMapsUrl($text)) {
            $expanded = self::expandGoogleMapsUrl($text);
            if ($expanded !== null && $expanded !== $text) {
                return self::parseCoordinateText($expanded);
            }
        }

        return null;
    }

    public static function isGoogleMapsUrl(string $text): bool
    {
        if (! preg_match('#^https?://#i', $text)) {
            return false;
        }

        return (bool) preg_match(
            '#^https?://(?:maps\.app\.)?goo\.gl/|(?:www\.)?google\.com/maps|maps\.google\.com|g\.page/#i',
            $text
        );
    }

    /**
     * Follow redirects for Google Maps short/share links and return the final URL.
     */
    public static function expandGoogleMapsUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || ! self::isGoogleMapsUrl($url)) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || ! self::isAllowedMapsHost($host)) {
            return null;
        }

        $effectiveUrl = null;

        try {
            Http::withHeaders([
                'User-Agent' => 'TESGroup/1.0 (hospital-map-coords; '.config('app.url', 'localhost').')',
                'Accept' => 'text/html,application/xhtml+xml',
                'Accept-Language' => 'th,en;q=0.8',
            ])
                ->withOptions([
                    'allow_redirects' => ['max' => 10],
                    'on_stats' => function (\GuzzleHttp\TransferStats $stats) use (&$effectiveUrl): void {
                        $effectiveUrl = (string) $stats->getEffectiveUri();
                    },
                ])
                ->timeout(15)
                ->get($url);
        } catch (Throwable) {
            return null;
        }

        return $effectiveUrl ?: null;
    }

    /**
     * @return array{lat: string, lng: string}|null
     */
    private static function parseCoordinateText(string $text): ?array
    {
        if (preg_match('/@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/', $text, $m)) {
            return self::normalizePair($m[1], $m[2]);
        }

        if (preg_match('/[?&]q=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/', $text, $m)) {
            return self::normalizePair($m[1], $m[2]);
        }

        if (preg_match('/[?&]ll=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/', $text, $m)) {
            return self::normalizePair($m[1], $m[2]);
        }

        if (preg_match('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', $text, $m)) {
            return self::normalizePair($m[1], $m[2]);
        }

        if (preg_match('/(-?\d+(?:\.\d+)?)\s*[,，]\s*(-?\d+(?:\.\d+)?)/', $text, $m)) {
            return self::normalizePair($m[1], $m[2]);
        }

        if (preg_match('/^(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)$/', $text, $m)) {
            return self::normalizePair($m[1], $m[2]);
        }

        return null;
    }

    private static function isAllowedMapsHost(string $host): bool
    {
        $host = strtolower($host);
        $allowed = [
            'maps.app.goo.gl',
            'goo.gl',
            'maps.google.com',
            'www.google.com',
            'google.com',
            'g.page',
        ];

        foreach ($allowed as $pattern) {
            if ($host === $pattern || str_ends_with($host, '.'.$pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{lat: string, lng: string}|null
     */
    public static function normalizePair(?string $lat, ?string $lng): ?array
    {
        if ($lat === null || $lng === null || $lat === '' || $lng === '') {
            return null;
        }

        $latF = (float) $lat;
        $lngF = (float) $lng;

        if ($latF < -90 || $latF > 90 || $lngF < -180 || $lngF > 180) {
            return null;
        }

        return [
            'lat' => rtrim(rtrim(sprintf('%.8f', $latF), '0'), '.'),
            'lng' => rtrim(rtrim(sprintf('%.8f', $lngF), '0'), '.'),
        ];
    }

    public static function toDisplayString(?string $lat, ?string $lng): string
    {
        if (! filled($lat) || ! filled($lng)) {
            return '';
        }

        return trim($lat).', '.trim($lng);
    }
}
