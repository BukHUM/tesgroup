<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tank list for change / check-in prepare (filtered, cached).
 */
class MobileTankScanListService
{
    private const CACHE_TTL_SECONDS = 120;

    private const MAX_ROWS = 2000;

    /**
     * @param  array<string, mixed>  $input
     * @return list<object>
     */
    public function listForMobile(array $input): array
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            return [];
        }

        $hospitalId = (int) ($input['hospital_id'] ?? $input['hosid'] ?? 0);
        $factoryId = (int) ($input['fac_id'] ?? $input['factory_id'] ?? 0);
        $cacheKey = 'mobile_tank_scan_list:v1:h'.$hospitalId.':f'.$factoryId;

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($hospitalId, $factoryId) {
            $sql = '
                SELECT id, qrcode, tank_weight
                FROM tb_tank_qrcde
                WHERE inactive = 0 AND hospital_id IS NOT NULL AND hospital_id <> 0
            ';
            $bindings = [];

            if ($hospitalId > 0) {
                $sql .= ' AND hospital_id = ?';
                $bindings[] = $hospitalId;
            } elseif ($factoryId > 0) {
                $sql .= ' AND hospital_id IN (
                    SELECT DISTINCT h.id FROM tb_hospital h
                    INNER JOIN tb_transaction t ON t.hospital_id = h.id AND t.inactive = 0
                    WHERE t.factory_id = ? AND h.inactive = 0
                )';
                $bindings[] = $factoryId;
            }

            $sql .= ' ORDER BY qrcode LIMIT '.self::MAX_ROWS;

            return DB::select($sql, $bindings);
        });
    }
}
