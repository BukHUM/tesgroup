<?php

namespace App\Services\Corporate;

use App\Models\Corporate\SiteSetting;
use App\Support\CorporateSite;
use Illuminate\Support\Facades\Storage;

/**
 * เนื้อหาส่วนหัว / hero / ค้นหาของเว็บบริษัท — อ่านจาก corporate_site_settings + ค่า default ใน config
 */
class CorporateSiteContentService
{
    public function brand(): array
    {
        $stored = SiteSetting::getValue('brand');
        $defaults = config('corporate.brand', []);

        if (! is_array($stored)) {
            return $defaults;
        }

        return array_merge($defaults, array_filter([
            'legal_name' => $stored['legal_name'] ?? null,
            'short_name' => $stored['short_name'] ?? null,
            'tagline' => $stored['tagline'] ?? null,
        ], fn ($v) => $v !== null && $v !== ''));
    }

    public function contact(): array
    {
        $defaults = config('corporate.contact', []);

        return [
            'phone' => SiteSetting::getValue('contact_phone') ?? ($defaults['phone'] ?? ''),
            'email' => SiteSetting::getValue('contact_email') ?? ($defaults['email'] ?? ''),
            'line' => SiteSetting::getValue('contact_line') ?? ($defaults['line'] ?? ''),
        ];
    }

    public function logoUrl(): string
    {
        $path = SiteSetting::getValue('logo_path');
        if (is_string($path) && $path !== '') {
            return Storage::disk('public')->url($path);
        }

        $fallback = (string) config('corporate.defaults.logo_url', '');
        if ($fallback !== '') {
            return str_starts_with($fallback, 'http') || str_starts_with($fallback, '/')
                ? (str_starts_with($fallback, '/') ? url($fallback) : $fallback)
                : asset($fallback);
        }

        return asset('logo-removebg-preview.png');
    }

    public function searchEnabled(): bool
    {
        $v = SiteSetting::getValue('search_enabled');
        if ($v === null) {
            return (bool) config('corporate.defaults.search_enabled', true);
        }

        return filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return list<array{label: string, href: string, active_match?: string}>
     */
    public function navItems(): array
    {
        $stored = SiteSetting::getValue('nav_menu');
        $items = is_array($stored) && $stored !== []
            ? $stored
            : (array) config('corporate.defaults.nav_menu', []);

        $out = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            if (array_key_exists('enabled', $item) && ! filter_var($item['enabled'], FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? ''));
            $target = trim((string) ($item['href'] ?? $item['target'] ?? ''));
            if ($label === '' || $target === '') {
                continue;
            }
            $out[] = [
                'label' => $label,
                'href' => $this->resolveHref($target),
                'active_match' => (string) ($item['active_match'] ?? $target),
            ];
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public function hero(): array
    {
        $defaults = (array) config('corporate.defaults.hero', []);
        $stored = SiteSetting::getValue('hero');
        $hero = is_array($stored) ? array_merge($defaults, $stored) : $defaults;

        $poster = $hero['video_poster_path'] ?? null;
        $bg = $hero['background_image_path'] ?? null;

        $hero['primary_cta_href'] = $this->resolveHref((string) ($hero['primary_cta_href'] ?? '#contact'));
        $hero['secondary_cta_href'] = $this->resolveHref((string) ($hero['secondary_cta_href'] ?? '#home'));
        $hero['video_poster_url'] = $this->publicDiskUrl(is_string($poster) ? $poster : null)
            ?? asset((string) config('corporate.defaults.hero_poster', 'assets/corporate/hero-truck.jpg'));
        $hero['background_image_url'] = $this->publicDiskUrl(is_string($bg) ? $bg : null)
            ?? $hero['video_poster_url'];

        if (! is_array($hero['cert_chips'] ?? null)) {
            $hero['cert_chips'] = $defaults['cert_chips'] ?? [];
        }

        return $hero;
    }

    public function resolveHref(string $target): string
    {
        $target = trim($target);
        if ($target === '') {
            return CorporateSite::route('home');
        }

        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://') || str_starts_with($target, 'mailto:')) {
            return $target;
        }

        if (str_starts_with($target, '#')) {
            return CorporateSite::route('home').$target;
        }

        if (str_starts_with($target, '/')) {
            return url($target);
        }

        // home#about | news | operations | search
        $hash = '';
        $key = $target;
        if (str_contains($target, '#')) {
            [$key, $frag] = explode('#', $target, 2);
            $hash = '#'.$frag;
            $key = trim($key);
        }

        return match ($key) {
            '', 'home' => CorporateSite::route('home').$hash,
            'news' => CorporateSite::route('news.index').$hash,
            'operations' => CorporateSite::route('operations').$hash,
            'search' => CorporateSite::route('search').$hash,
            'contact' => CorporateSite::route('home').'#contact',
            default => CorporateSite::route('home').(str_starts_with($target, '#') ? $target : ''),
        };
    }

    private function publicDiskUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
