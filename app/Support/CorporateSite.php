<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;

class CorporateSite
{
    public static function publicPrefix(): string
    {
        return trim((string) config('corporate.public_prefix', ''), '/');
    }

    public static function publicDomain(): ?string
    {
        $domain = config('corporate.public_domain');

        return filled($domain) ? (string) $domain : null;
    }

    public static function cmsPath(): string
    {
        return trim((string) config('corporate.cms_path', 'cms'), '/') ?: 'cms';
    }

    /**
     * Absolute URL for a corporate public path (e.g. "news", "news/foo").
     */
    public static function url(string $path = ''): string
    {
        $path = trim($path, '/');
        $canonical = config('corporate.url');

        if (filled($canonical)) {
            $base = rtrim((string) $canonical, '/');
            $prefix = self::publicPrefix();
            $segments = array_filter([$prefix, $path], fn ($s) => $s !== '');

            return $base.($segments === [] ? '' : '/'.implode('/', $segments));
        }

        $prefix = self::publicPrefix();
        $relative = trim(($prefix !== '' ? $prefix.'/' : '').$path, '/');
        $relative = $relative === '' ? '/' : '/'.$relative;

        $domain = self::publicDomain();
        if ($domain) {
            $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

            return $scheme.'://'.$domain.($relative === '/' ? '/' : $relative);
        }

        return url($relative === '/' ? '/' : ltrim($relative, '/'));
    }

    public static function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        $name = str_starts_with($name, 'corporate.') ? $name : 'corporate.'.$name;

        return route($name, $parameters, $absolute);
    }

    /**
     * Validate config: empty prefix requires a separate public domain.
     */
    public static function assertRoutingSafe(): void
    {
        if (self::publicPrefix() !== '') {
            return;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $publicDomain = self::publicDomain();

        if ($publicDomain === null || ($appHost && strcasecmp($publicDomain, $appHost) === 0)) {
            throw new \RuntimeException(
                'CORPORATE_PUBLIC_PREFIX is empty; set CORPORATE_PUBLIC_DOMAIN to a host different from APP_URL, or set a non-empty prefix.'
            );
        }
    }
}
