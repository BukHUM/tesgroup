<?php

namespace App\Support;

use App\Support\SchemaCache;


/**
 * SQL สำหรับ Mobile/legacy API — อีเมลจาก tb_hospital_email แทนคอลัมน์ email011…
 */
final class HospitalEmailSql
{
    /** @var array<string, string> legacy column => label */
    private const LABEL_BY_LEGACY_COLUMN = [
        'email011' => 'primary',
        'email012' => 'backup',
        'email02' => 'extra_1',
        'email03' => 'extra_2',
        'email04' => 'extra_3',
        'email05' => 'extra_4',
    ];

    public static function legacyEmailSelect(string $hospitalAlias, string $legacyColumn): string
    {
        if (! SchemaCache::hasTable('tb_hospital_email')) {
            return 'NULL';
        }

        $label = self::LABEL_BY_LEGACY_COLUMN[$legacyColumn] ?? $legacyColumn;
        $h = $hospitalAlias;

        return "(
            SELECT e.email
            FROM tb_hospital_email e
            WHERE e.hospital_id = {$h}.id
              AND e.inactive = 0
              AND e.label = '{$label}'
            LIMIT 1
        )";
    }

    public static function hospitalTypeSelect(string $hospitalAlias): string
    {
        $h = $hospitalAlias;

        if (SchemaCache::hasColumn('tb_hospital', 'hospital_type_id') && SchemaCache::hasTable('tb_hospital_type')) {
            return "(
                SELECT t.type_name
                FROM tb_hospital_type t
                WHERE t.id = {$h}.hospital_type_id
                LIMIT 1
            )";
        }

        if (SchemaCache::hasColumn('tb_hospital', 'hospital_type')) {
            return "{$h}.hospital_type";
        }

        return 'NULL';
    }
}
