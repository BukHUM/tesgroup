<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Request-scoped cache for schema introspection (hasTable / hasColumn).
 *
 * Avoids repeated information_schema queries when many services check
 * the same tables during one HTTP request.
 */
final class SchemaCache
{
    /** @var array<string, bool> */
    private static array $hasTable = [];

    /** @var array<string, array<string, true>> */
    private static array $columns = [];

    public static function hasTable(string $table): bool
    {
        if (! array_key_exists($table, self::$hasTable)) {
            self::$hasTable[$table] = Schema::hasTable($table);
        }

        return self::$hasTable[$table];
    }

    public static function hasColumn(string $table, string $column): bool
    {
        $listing = self::columnListing($table);

        return isset($listing[strtolower($column)]);
    }

    /** Clear request-scoped cache (tests / long-running workers). */
    public static function reset(): void
    {
        self::$hasTable = [];
        self::$columns = [];
    }

    /**
     * @return array<string, true> lowercase column name => true
     */
    private static function columnListing(string $table): array
    {
        if (! array_key_exists($table, self::$columns)) {
            if (! self::hasTable($table)) {
                self::$columns[$table] = [];

                return self::$columns[$table];
            }

            $names = Schema::getColumnListing($table);
            self::$columns[$table] = array_fill_keys(
                array_map(static fn (string $name): string => strtolower($name), $names),
                true,
            );
        }

        return self::$columns[$table];
    }
}
