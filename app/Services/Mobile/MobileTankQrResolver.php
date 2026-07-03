<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\DB;

/**
 * Resolve tank master row from scanned QR text.
 */
class MobileTankQrResolver
{
    /**
     * @return object{id: int, qrcode: string, tank_weight: float|string|null}|null
     */
    public function findActiveByQrcode(string $qrcode): ?object
    {
        $qrcode = trim($qrcode);
        if ($qrcode === '') {
            return null;
        }

        $row = DB::table('tb_tank_qrcde')
            ->where('inactive', 0)
            ->where(function ($q) use ($qrcode) {
                $q->where('qrcode', $qrcode)->orWhere('tank_code', $qrcode);
            })
            ->first(['id', 'qrcode', 'tank_weight', 'tank_code', 'hospital_id']);

        return $row ?: null;
    }

    public function tankWeightOf(?object $tank): float
    {
        if ($tank === null) {
            return 0.0;
        }

        return (float) ($tank->tank_weight ?? 0);
    }
}
