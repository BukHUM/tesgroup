<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\DB;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;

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

    /**
     * ถังเสมือน 01-0000000 สำหรับโหมดถุง / Demo weigh — สร้างอัตโนมัติถ้ายังไม่มี
     *
     * @return object{id: int, qrcode: string, tank_weight: float|string|null}|null
     */
    public function ensureActiveVirtualBagTank(): ?object
    {
        $qrcode = TransactionCollectionMode::BAG_VIRTUAL_QRCODE;
        $existing = $this->findActiveByQrcode($qrcode);
        if ($existing !== null) {
            return $existing;
        }

        if (! SchemaCache::hasTable('tb_tank_qrcde')) {
            return null;
        }

        $row = DB::table('tb_tank_qrcde')
            ->where(function ($q) use ($qrcode) {
                $q->where('qrcode', $qrcode)->orWhere('tank_code', $qrcode);
            })
            ->first(['id']);

        $now = now();
        if ($row !== null) {
            DB::table('tb_tank_qrcde')->where('id', (int) $row->id)->update([
                'inactive' => 0,
                'qrcode' => $qrcode,
                'tank_code' => $qrcode,
                'tank_name' => TransactionCollectionMode::BAG_DISPLAY_LABEL,
                'updated_at' => $now,
            ]);

            return $this->findActiveByQrcode($qrcode);
        }

        $payload = [
            'inactive' => 0,
            'tank_code' => $qrcode,
            'tank_name' => TransactionCollectionMode::BAG_DISPLAY_LABEL,
            'qrcode' => $qrcode,
            'tank_weight' => 0,
            'hospital_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (SchemaCache::hasColumn('tb_tank_qrcde', 'capacity')) {
            $payload['capacity'] = 0;
        }

        DB::table('tb_tank_qrcde')->insert($payload);

        return $this->findActiveByQrcode($qrcode);
    }
}
