<?php

namespace App\Support;

use App\Support\SchemaCache;


/**
 * SQL สำหรับ Mobile API — คอลัมน์ legacy บนสัญญา รพ. จาก junction.
 */
final class HospitalContractSql
{
    public static function driverIdSelect(string $alias): string
    {
        return self::userIdSelect($alias, 'driver', 1, 'driver_id');
    }

    public static function workerIdSelect(string $alias, int $seq): string
    {
        return self::userIdSelect($alias, 'worker', $seq, 'worker_id'.$seq);
    }

    public static function tankIdsSelect(string $alias): string
    {
        $c = $alias;

        if (! SchemaCache::hasTable('tb_hospital_contract_tank')) {
            if (SchemaCache::hasColumn('tb_hospital_contract', 'tank_ids')) {
                return "{$c}.tank_ids";
            }

            return 'NULL';
        }

        return "NULLIF((
            SELECT GROUP_CONCAT(COALESCE(tq.qrcode, tq.tank_code) ORDER BY ct.seq SEPARATOR ',')
            FROM tb_hospital_contract_tank ct
            LEFT JOIN tb_tank_qrcde tq ON tq.id = ct.qr_id AND ct.qr_id > 0
            WHERE ct.contract_id = {$c}.id
              AND ct.inactive = 0
              AND tq.id IS NOT NULL
        ), '')";
    }

    private static function userIdSelect(string $alias, string $role, int $seq, string $legacyColumn): string
    {
        $c = $alias;

        if (SchemaCache::hasTable('tb_hospital_contract_worker')) {
            return "(
                SELECT w.user_id
                FROM tb_hospital_contract_worker w
                WHERE w.contract_id = {$c}.id
                  AND w.inactive = 0
                  AND w.role = '{$role}'
                  AND w.seq = {$seq}
                LIMIT 1
            )";
        }

        if (SchemaCache::hasColumn('tb_hospital_contract', $legacyColumn)) {
            return "{$c}.{$legacyColumn}";
        }

        return 'NULL';
    }
}
