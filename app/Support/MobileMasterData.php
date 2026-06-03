<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Master data for mobile (positions + tank QR lookup tables).
 */
class MobileMasterData
{
    /**
     * @return array<int, object>
     */
    public static function allPositions(): array
    {
        try {
            return DB::select("
                SELECT id,hospital_name as name,'hos' as dt_group
                FROM tb_hospital
                where inactive = 0 and IFNULL(zone_id,'') not in ('TES','') and IFNULL(hospital_name,'') <> ''
                union all
                SELECT id,shot_name,'fac' as dt_group
                FROM tb_factory
                where inactive = 0
                union all
                SELECT id,CONCAT('ทะเบียนรถ ', IFNULL(car_no, '')) as name,'car' as dt_group
                FROM tb_car
                where inactive = 0
            ");
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, object>
     */
    public static function tankQrCodes(): array
    {
        return self::tankQrCodesForHospitals([]);
    }

    /**
     * Tank QR rows for given hospitals (empty = all hospitals with tanks).
     *
     * @param  array<int, int>  $hospitalIds
     * @return array<int, object>
     */
    public static function tankQrCodesForHospitals(array $hospitalIds): array
    {
        try {
            $ids = array_values(array_unique(array_filter(array_map('intval', $hospitalIds))));
            if ($ids === []) {
                return DB::select('
                    SELECT id, hospital_id, qrcode, tank_weight
                    FROM tb_tank_qrcde
                    WHERE inactive = 0 AND hospital_id <> 0
                ');
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            return DB::select("
                SELECT id, hospital_id, qrcode, tank_weight
                FROM tb_tank_qrcde
                WHERE inactive = 0
                AND hospital_id IN ({$placeholders})
            ", $ids);
        } catch (\Throwable) {
            return [];
        }
    }
}
