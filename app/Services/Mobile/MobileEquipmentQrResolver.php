<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resolve equipment QR codes (inverters, printers, scales) — same tables as check-in prepare.
 */
final class MobileEquipmentQrResolver
{
    /**
     * @return array{type: string, id: int, label: string}|null
     */
    public function resolve(string $qrcode): ?array
    {
        $qrcode = trim($qrcode);
        if ($qrcode === '') {
            return null;
        }

        $tables = [
            ['table' => 'tb_inverters', 'prefix' => 'UPS/อินเวอร์เตอร์'],
            ['table' => 'tb_printers', 'prefix' => 'เครื่องพิมพ์'],
            ['table' => 'tb_scales', 'prefix' => 'เครื่องชั่ง'],
        ];

        foreach ($tables as $cfg) {
            if (! Schema::hasTable($cfg['table']) || ! Schema::hasColumn($cfg['table'], 'qr_code')) {
                continue;
            }

            $row = DB::table($cfg['table'])
                ->where('qr_code', $qrcode)
                ->where('status', 'active')
                ->first();

            if ($row === null) {
                continue;
            }

            $brand = trim((string) ($row->brand ?? ''));
            $model = trim((string) ($row->model ?? ''));
            $parts = array_filter([$cfg['prefix'], $brand, $model, $qrcode]);

            return [
                'type' => 'equipment',
                'id' => (int) $row->id,
                'label' => implode(' ', $parts),
            ];
        }

        return null;
    }
}
