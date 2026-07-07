<?php

namespace App\Support;

use App\Support\SchemaCache;

/**
 * tb_checkin time columns — legacy DBs use checkin_time; newer use checkin_datetime.
 * Staging often has BOTH; checkin_time may be NOT NULL without default.
 */
final class CheckinTimeColumns
{
    public static function primary(): string
    {
        if (! SchemaCache::hasTable('tb_checkin')) {
            return 'checkin_time';
        }

        return SchemaCache::hasColumn('tb_checkin', 'checkin_datetime')
            ? 'checkin_datetime'
            : 'checkin_time';
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function applyTimestamp(array $row, \DateTimeInterface|string $at): array
    {
        $col = self::primary();
        $row[$col] = $at;

        if ($col === 'checkin_datetime' && SchemaCache::hasColumn('tb_checkin', 'checkin_time')) {
            $row['checkin_time'] = $at;
        }

        return $row;
    }
}
