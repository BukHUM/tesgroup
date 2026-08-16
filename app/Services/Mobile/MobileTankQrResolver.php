<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;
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

    /**
     * โหมด Demo — สุ่มถังจริงในระบบ (ไม่สร้างรหัสปลอม)
     *
     * ลำดับความสำคัญ: โรงพยาบาลในรายการ → สายงานของพนักงาน → ถังที่ผูกโรงพยาบาลใดก็ได้ → ถัง active ใดก็ได้
     *
     * @param  list<int>  $excludeTankIds
     * @return object{id: int, qrcode: string, tank_weight: float|string|null, tank_code?: string, hospital_id?: int|null}|null
     */
    public function pickActiveForDemo(
        ?User $user = null,
        ?int $hospitalId = null,
        array $excludeTankIds = [],
    ): ?object {
        if (! SchemaCache::hasTable('tb_tank_qrcde')) {
            return null;
        }

        $bagQr = TransactionCollectionMode::BAG_VIRTUAL_QRCODE;
        $exclude = array_values(array_unique(array_filter(
            array_map(static fn ($id) => (int) $id, $excludeTankIds),
            static fn (int $id) => $id > 0,
        )));

        $base = function () use ($bagQr, $exclude) {
            $q = DB::table('tb_tank_qrcde')->where('inactive', 0);
            $q->where(function ($inner) use ($bagQr) {
                $inner->whereNull('qrcode')
                    ->orWhere('qrcode', '!=', $bagQr);
            });
            if ($exclude !== []) {
                $q->whereNotIn('id', $exclude);
            }

            return $q;
        };

        $columns = ['id', 'qrcode', 'tank_weight', 'tank_code', 'hospital_id'];

        if ($hospitalId !== null && $hospitalId > 0
            && SchemaCache::hasColumn('tb_tank_qrcde', 'hospital_id')) {
            $rows = $base()
                ->where('hospital_id', $hospitalId)
                ->orderByDesc('id')
                ->limit(40)
                ->get($columns);
            $picked = $this->pickRandomRow($rows);
            if ($picked !== null) {
                return $picked;
            }
        }

        $userRouteIds = [];
        try {
            if ($user !== null) {
                $userRouteIds = array_values(array_filter(
                    array_map(static fn ($id) => (int) $id, $user->workRouteIds()),
                    static fn (int $id) => $id > 0,
                ));
            }
        } catch (\Throwable) {
            $userRouteIds = [];
        }

        if ($userRouteIds !== [] && SchemaCache::hasTable('tb_tank_parent_zone')) {
            $tankIds = DB::table('tb_tank_parent_zone')
                ->whereIn('parent_zone_id', $userRouteIds)
                ->pluck('tank_id')
                ->map(static fn ($id) => (int) $id)
                ->filter(static fn (int $id) => $id > 0)
                ->unique()
                ->values()
                ->all();
            if ($tankIds !== []) {
                $rows = $base()
                    ->whereIn('id', $tankIds)
                    ->orderByDesc('id')
                    ->limit(40)
                    ->get($columns);
                $picked = $this->pickRandomRow($rows);
                if ($picked !== null) {
                    return $picked;
                }
            }
        }

        if (SchemaCache::hasColumn('tb_tank_qrcde', 'hospital_id')) {
            $rows = $base()
                ->whereNotNull('hospital_id')
                ->where('hospital_id', '>', 0)
                ->orderByDesc('id')
                ->limit(40)
                ->get($columns);
            $picked = $this->pickRandomRow($rows);
            if ($picked !== null) {
                return $picked;
            }
        }

        $rows = $base()->orderByDesc('id')->limit(40)->get($columns);

        return $this->pickRandomRow($rows);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>|iterable<object>  $rows
     */
    private function pickRandomRow(iterable $rows): ?object
    {
        $list = [];
        foreach ($rows as $row) {
            $list[] = $row;
        }
        if ($list === []) {
            return null;
        }
        shuffle($list);

        return $list[0];
    }
}
