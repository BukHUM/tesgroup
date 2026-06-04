<?php

namespace App\Services\Mobile;

use Illuminate\Http\Request;

/**
 * Optional payload sections for mobile list APIs (hos / fac).
 */
final class MobileListIncludeFlags
{
    public function __construct(
        public readonly bool $includeHoscode,
        public readonly bool $includeStats,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            includeHoscode: self::parseBool($request, 'include_hoscode', true),
            includeStats: self::parseBool($request, 'include_stats', true),
        );
    }

    private static function parseBool(Request $request, string $key, bool $default): bool
    {
        if (! $request->has($key)) {
            return $default;
        }

        $value = $request->input($key);

        return ! in_array($value, [0, '0', false, 'false', 'no'], true);
    }
}
