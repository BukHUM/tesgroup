<?php

namespace App\Support;

use InvalidArgumentException;

class ConsoleScriptRegistry
{
    public static function groups(): array
    {
        return config('console_scripts.groups', []);
    }

    public static function scripts(): array
    {
        return config('console_scripts.scripts', []);
    }

    public static function find(string $slug): ?array
    {
        $script = self::scripts()[$slug] ?? null;
        if ($script === null) {
            return null;
        }

        return array_merge(['slug' => $slug], $script);
    }

    public static function findOrFail(string $slug): array
    {
        $script = self::find($slug);
        if ($script === null) {
            throw new InvalidArgumentException("Unknown script: {$slug}");
        }

        return $script;
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public static function grouped(): array
    {
        $grouped = [];
        foreach (self::groups() as $key => $meta) {
            $grouped[$key] = [
                'meta' => $meta,
                'scripts' => [],
            ];
        }

        foreach (self::scripts() as $slug => $script) {
            $group = $script['group'] ?? 'maintenance';
            if (! isset($grouped[$group])) {
                $grouped[$group] = [
                    'meta' => ['label' => $group, 'icon' => 'fa-terminal', 'description' => ''],
                    'scripts' => [],
                ];
            }
            $grouped[$group]['scripts'][] = array_merge(['slug' => $slug], $script);
        }

        return $grouped;
    }
}
