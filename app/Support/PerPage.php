<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Resolves the page size for every list (web + API) from a whitelist.
 * Default 20; options 20 / 40 / 50 / 100 (config/project.php).
 */
final class PerPage
{
    public const QUERY_KEY = 'per_page';

    /** @return list<int> */
    public static function options(): array
    {
        return array_map('intval', (array) config('project.pagination.options', [20, 40, 50, 100]));
    }

    public static function default(): int
    {
        return (int) config('project.pagination.default', 20);
    }

    public static function fromRequest(?Request $request = null): int
    {
        $value = ($request ?? request())->integer(self::QUERY_KEY, self::default());

        return in_array($value, self::options(), true) ? $value : self::default();
    }
}
