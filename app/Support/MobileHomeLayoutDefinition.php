<?php

namespace App\Support;

use App\Models\Dashboard;

class MobileHomeLayoutDefinition
{
    /** @var list<string> */
    public const MENU_KEYS = [
        'collection',
        'factory',
        'factory_visit',
        'transfer_hub',
        'transfer_haul',
        'checkin_prepare',
        'tank_change',
        'first_weight',
        'end_of_day',
    ];

    /** @var list<string> */
    public const WIDGET_KEYS = [
        'server_clock',
        'employee_profile',
        'collection_stats',
        'factory_ops_stats',
        'executive_overview',
        'menu_tiles',
    ];

    /**
     * @return array{widgets: list<string>, menus: array<string, bool>}
     */
    public static function presetForCode(string $code): array
    {
        return match ($code) {
            Dashboard::CODE_EXECUTIVE => [
                'widgets' => ['server_clock', 'executive_overview', 'factory_ops_stats', 'menu_tiles'],
                'menus' => [
                    'collection' => true,
                    'factory' => true,
                    'factory_visit' => true,
                    'transfer_hub' => false,
                    'transfer_haul' => false,
                    'checkin_prepare' => false,
                    'tank_change' => false,
                    'first_weight' => false,
                    'end_of_day' => false,
                ],
            ],
            Dashboard::CODE_ADMIN => [
                'widgets' => [
                    'server_clock',
                    'employee_profile',
                    'collection_stats',
                    'factory_ops_stats',
                    'menu_tiles',
                ],
                'menus' => self::allMenus(true),
            ],
            default => [
                'widgets' => ['server_clock', 'employee_profile', 'collection_stats', 'menu_tiles'],
                'menus' => [
                    'collection' => true,
                    'factory' => false,
                    'factory_visit' => true,
                    // เมนูส่งต่อปิดไว้ก่อน — เปิดเฉพาะบทบาทที่ทำงานส่งต่อ (ตั้งที่ Home ตามบทบาท)
                    'transfer_hub' => false,
                    'transfer_haul' => false,
                    'checkin_prepare' => true,
                    'tank_change' => false,
                    'first_weight' => false,
                    'end_of_day' => true,
                ],
            ],
        };
    }

    /**
     * @return array{widgets: list<string>, menus: array<string, bool>}
     */
    public static function fallback(): array
    {
        return self::presetForCode(Dashboard::CODE_DEFAULT);
    }

    /**
     * @param  mixed  $raw
     * @return array{widgets: list<string>, menus: array<string, bool>}
     */
    public static function normalize(mixed $raw, string $codeFallback = Dashboard::CODE_DEFAULT): array
    {
        $preset = self::presetForCode($codeFallback);

        if (! is_array($raw)) {
            return $preset;
        }

        $widgets = [];
        foreach ($raw['widgets'] ?? [] as $widget) {
            $key = is_string($widget) ? trim($widget) : '';
            if ($key !== '' && in_array($key, self::WIDGET_KEYS, true)) {
                $widgets[] = $key;
            }
        }
        if ($widgets === []) {
            $widgets = $preset['widgets'];
        }

        $menus = self::emptyMenus(false);
        $rawMenus = is_array($raw['menus'] ?? null) ? $raw['menus'] : [];
        foreach (self::MENU_KEYS as $menuKey) {
            if (array_key_exists($menuKey, $rawMenus)) {
                $menus[$menuKey] = self::toBool($rawMenus[$menuKey]);
            } else {
                $menus[$menuKey] = $preset['menus'][$menuKey] ?? false;
            }
        }

        // ถ้า layout เก่าไม่มี key factory_visit แต่เปิด factory ไว้ — เปิด factory_visit ให้ด้วย (migrate)
        if (! array_key_exists('factory_visit', $rawMenus) && ($menus['factory'] ?? false)) {
            $menus['factory_visit'] = true;
        }
        if (! array_key_exists('end_of_day', $rawMenus)) {
            $menus['end_of_day'] = $preset['menus']['end_of_day'] ?? true;
        }

        return [
            'widgets' => array_values(array_unique($widgets)),
            'menus' => $menus,
        ];
    }

    /**
     * Union menus (OR) and widgets when user has multiple roles.
     *
     * @param  array{widgets: list<string>, menus: array<string, bool>}  $base
     * @param  array{widgets?: list<string>, menus?: array<string, bool>}  $overlay
     * @return array{widgets: list<string>, menus: array<string, bool>}
     */
    public static function mergeUnion(array $base, array $overlay): array
    {
        $menus = $base['menus'];
        foreach ($overlay['menus'] ?? [] as $key => $value) {
            if (! in_array($key, self::MENU_KEYS, true)) {
                continue;
            }
            if ($value) {
                $menus[$key] = true;
            }
        }

        $widgets = array_fill_keys($base['widgets'], true);
        foreach ($overlay['widgets'] ?? [] as $widget) {
            if (is_string($widget) && in_array($widget, self::WIDGET_KEYS, true)) {
                $widgets[$widget] = true;
            }
        }

        return [
            'widgets' => array_values(array_keys($widgets)),
            'menus' => $menus,
        ];
    }

    /**
     * @param  array<string, bool>  $globalFeatures  keys: menu_collection, home_employee_profile, …
     * @return array{code: string, name: string, widgets: list<string>, menus: array<string, bool>}
     */
    public static function toApiPayload(
        string $code,
        string $name,
        array $layout,
        array $globalFeatures,
    ): array {
        $menus = [];
        foreach (self::MENU_KEYS as $menuKey) {
            $globalKey = 'menu_'.$menuKey;
            $globalOn = (bool) ($globalFeatures[$globalKey] ?? true);
            $menus[$menuKey] = $globalOn && ($layout['menus'][$menuKey] ?? false);
        }

        $widgets = $layout['widgets'];
        if (! ($globalFeatures['home_employee_profile'] ?? true)) {
            $widgets = array_values(array_filter(
                $widgets,
                fn (string $w) => $w !== 'employee_profile'
            ));
        }

        return [
            'code' => $code,
            'name' => $name,
            'widgets' => $widgets,
            'menus' => $menus,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{widgets: list<string>, menus: array<string, bool>}
     */
    public static function fromFormInput(array $input): array
    {
        $widgets = [];
        foreach ($input['mobile_widgets'] ?? [] as $widget) {
            $key = is_string($widget) ? trim($widget) : '';
            if ($key !== '' && in_array($key, self::WIDGET_KEYS, true)) {
                $widgets[] = $key;
            }
        }

        $menus = self::emptyMenus(false);
        $rawMenus = is_array($input['mobile_menus'] ?? null) ? $input['mobile_menus'] : [];
        foreach (self::MENU_KEYS as $menuKey) {
            $menus[$menuKey] = ! empty($rawMenus[$menuKey]);
        }

        if ($widgets === []) {
            $widgets = ['server_clock', 'menu_tiles'];
        }

        return [
            'widgets' => array_values(array_unique($widgets)),
            'menus' => $menus,
        ];
    }

    /**
     * @return array<string, bool>
     */
    private static function allMenus(bool $enabled): array
    {
        return self::emptyMenus($enabled);
    }

    /**
     * @return array<string, bool>
     */
    private static function emptyMenus(bool $default): array
    {
        $menus = [];
        foreach (self::MENU_KEYS as $key) {
            $menus[$key] = $default;
        }

        return $menus;
    }

    private static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array((string) $value, ['1', 'true', 'yes'], true);
    }
}
