<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Prevents reusing a tank QR after it has been scanned down (hos/fac) or weighed elsewhere.
 */
class MobileTankDownScanGuard
{
    /** @var list<string> */
    private const DOWN_GROUPS = ['hos'];

    /**
     * Block loading tank onto truck when already in use elsewhere.
     *
     * @param  bool  $allowOvernightHospitalPickup  When true, active hos placement does not block car load
     *                                              (caller will close hos after validation).
     * @return string|null Error message in Thai when blocked; null when allowed.
     */
    public function assertAvailableForCarLoad(
        int $qrId,
        string $qr,
        int $currentTnId = -1,
        bool $skipHospitalPlacementChecks = false,
        bool $allowOvernightHospitalPickup = false,
    ): ?string {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return null;
        }

        $onTruck = $this->findActiveCarScan($qrId, $qr, $currentTnId);
        if ($onTruck !== null) {
            return $this->formatOnTruckMessage($onTruck);
        }

        if ($skipHospitalPlacementChecks) {
            return null;
        }

        if (! $allowOvernightHospitalPickup) {
            $hosMsg = $this->blockingDownScanMessage($qrId, $qr, null);
            if ($hosMsg !== null) {
                return $hosMsg;
            }
        }

        return $this->blockingWeighedElsewhereMessage($qrId, $qr, $currentTnId);
    }

    /**
     * Require tank to be on truck before factory drop scan.
     */
    public function assertTankOnTruckForFactoryDrop(int $qrId, string $qr = ''): ?string
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return 'ระบบถังยังไม่พร้อม';
        }

        $onTruck = $this->findActiveCarScan($qrId, $qr);
        if ($onTruck === null) {
            return 'ถังนี้ไม่อยู่ในรถ — สแกนถังขึ้นรถก่อนคืนโรงกำจัด';
        }

        return null;
    }

    /**
     * @return string|null Error message in Thai when the QR is already in use; null when allowed.
     */
    public function assertQrAvailableForDownScan(
        int $qrId,
        string $qr,
        int $currentTnId = -1,
        ?int $excludeScanRowId = null,
    ): ?string {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return null;
        }

        $downMsg = $this->blockingDownScanMessage($qrId, $qr, $excludeScanRowId);
        if ($downMsg !== null) {
            return $downMsg;
        }

        return $this->blockingWeighedElsewhereMessage($qrId, $qr, $currentTnId);
    }

    /**
     * @return string|null Error message when QR already has an active weighed line.
     */
    public function assertQrAvailableForWeighing(int $qrId, string $qr, int $currentTnId): ?string
    {
        // ถังเสมือน / Demo QR — อนุญาตชั่งหลายบรรทัดในรายการเดียวกัน
        if (TransactionCollectionMode::isBagDetailQrcode($qr)) {
            return null;
        }

        if (! SchemaCache::hasTable('tb_transaction_dtl')) {
            return null;
        }

        $row = $this->findActiveWeighedLine($qrId, $qr);
        if ($row === null) {
            return null;
        }

        if ((int) $row->transaction_id === $currentTnId) {
            return 'ถังนี้ถูกชั่งน้ำหนักแล้วในรายการนี้ — ไม่สามารถสแกนซ้ำได้';
        }

        return $this->formatWeighedMessage($row);
    }

    private function blockingDownScanMessage(int $qrId, string $qr, ?int $excludeScanRowId): ?string
    {
        $row = $this->findActiveDownScan($qrId, $qr, $excludeScanRowId);
        if ($row === null) {
            return null;
        }

        return $this->formatDownScanMessage($row);
    }

    private function blockingWeighedElsewhereMessage(int $qrId, string $qr, int $currentTnId): ?string
    {
        $row = $this->findActiveWeighedLine($qrId, $qr);
        if ($row === null) {
            return null;
        }

        if ((int) $row->transaction_id === $currentTnId) {
            return null;
        }

        return $this->formatWeighedMessage($row);
    }

    private function findActiveDownScan(int $qrId, string $qr, ?int $excludeScanRowId): ?object
    {
        $q = DB::table('tb_tank_no_scan as s')
            ->leftJoin('tb_hospital as h', 'h.id', '=', 's.group_id')
            ->leftJoin('tb_factory as f', 'f.id', '=', 's.group_id')
            ->where('s.inactive', 0)
            ->whereIn('s.dt_group', self::DOWN_GROUPS)
            ->orderByDesc('s.id')
            ->select([
                's.id',
                's.dt_group',
                's.group_id',
                's.tn_id',
                's.created_at',
                'h.hospital_name as hospital_name',
                'f.full_name as factory_name',
            ]);

        $this->applyTankIdentityFilter($q, 's', $qrId, $qr);

        if ($excludeScanRowId !== null && $excludeScanRowId > 0) {
            $q->where('s.id', '!=', $excludeScanRowId);
        }

        return $q->first();
    }

    private function findActiveWeighedLine(int $qrId, string $qr): ?object
    {
        if (! SchemaCache::hasTable('tb_transaction_dtl')) {
            return null;
        }

        $q = DB::table('tb_transaction_dtl as d')
            ->join('tb_transaction as tx', function ($join): void {
                $join->on('tx.id', '=', 'd.transaction_id')->where('tx.inactive', 0);
            })
            ->leftJoin('tb_hospital as h', 'h.id', '=', 'tx.hospital_id')
            ->where('d.inactive', 0)
            ->orderByDesc('d.id')
            ->select([
                'd.transaction_id',
                'd.created_at',
                'h.hospital_name as hospital_name',
            ]);

        $this->applyTankIdentityFilter($q, 'd', $qrId, $qr);

        return $q->first();
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function applyTankIdentityFilter($query, string $alias, int $qrId, string $qr): void
    {
        $query->where(function ($w) use ($alias, $qrId, $qr): void {
            if ($qrId > 0) {
                $w->where("{$alias}.qr_id", $qrId);
            }

            if ($qr === '') {
                return;
            }

            if ($alias === 'd') {
                if (SchemaCache::hasColumn('tb_transaction_dtl', 'qrcode')) {
                    $qrId > 0 ? $w->orWhere("{$alias}.qrcode", $qr) : $w->where("{$alias}.qrcode", $qr);
                } elseif ($qrId <= 0) {
                    $w->whereIn("{$alias}.qr_id", function ($sub) use ($qr): void {
                        $sub->select('id')->from('tb_tank_qrcde')
                            ->where('inactive', 0)
                            ->where(function ($t) use ($qr): void {
                                $t->where('qrcode', $qr)->orWhere('tank_code', $qr);
                            });
                    });
                }

                return;
            }

            if ($qrId > 0) {
                $w->orWhere("{$alias}.qr", $qr);

                return;
            }

            $w->where("{$alias}.qr", $qr);
        });
    }

    private function findActiveCarScan(int $qrId, string $qr, ?int $excludeTnId = null): ?object
    {
        $q = DB::table('tb_tank_no_scan as s')
            ->leftJoin('tb_car as c', 'c.id', '=', 's.group_id')
            ->where('s.inactive', 0)
            ->where('s.dt_group', 'car')
            ->orderByDesc('s.id')
            ->select([
                's.id',
                's.tn_id',
                's.created_at',
                'c.car_no',
            ]);

        $this->applyTankIdentityFilter($q, 's', $qrId, $qr);

        if ($excludeTnId !== null && $excludeTnId > 0) {
            $q->where('s.tn_id', '!=', $excludeTnId);
        }

        return $q->first();
    }

    private function formatOnTruckMessage(object $row): string
    {
        $tnId = (int) ($row->tn_id ?? 0);
        $when = $this->formatWhen($row->created_at ?? null);
        $plate = trim((string) ($row->car_no ?? ''));
        $place = $plate !== '' ? "รถ {$plate}" : 'รถอื่น';

        return "ถังนี้อยู่บน{$place}แล้ว (รายการ #{$tnId}{$when}) — ไม่สามารถสแกนขึ้นรถซ้ำได้";
    }

    private function formatDownScanMessage(object $row): string
    {
        $tnId = (int) ($row->tn_id ?? 0);
        $when = $this->formatWhen($row->created_at ?? null);

        if ((string) ($row->dt_group ?? '') === 'fac') {
            $factory = trim((string) ($row->factory_name ?? ''));
            $place = $factory !== '' ? "โรงกำจัด {$factory}" : 'โรงกำจัด';

            return "ถังนี้คืน{$place}แล้ว (รายการ #{$tnId}{$when})";
        }

        $hospital = trim((string) ($row->hospital_name ?? ''));
        $place = $hospital !== '' ? "โรงพยาบาล {$hospital}" : 'โรงพยาบาล';

        return "ถังนี้สแกนลงแล้วที่{$place} (รายการ #{$tnId}{$when}) — ไม่สามารถสแกนซ้ำได้";
    }

    private function formatWeighedMessage(object $row): string
    {
        $txnId = (int) ($row->transaction_id ?? 0);
        $when = $this->formatWhen($row->created_at ?? null);
        $hospital = trim((string) ($row->hospital_name ?? ''));

        if ($hospital !== '') {
            return "ถังนี้ถูกชั่งน้ำหนักแล้วที่โรงพยาบาล {$hospital} (รายการ #{$txnId}{$when}) — ไม่สามารถสแกนซ้ำได้";
        }

        return "ถังนี้ถูกชั่งน้ำหนักแล้วในระบบ (รายการ #{$txnId}{$when}) — ไม่สามารถสแกนซ้ำได้";
    }

    private function formatWhen(mixed $createdAt): string
    {
        if ($createdAt === null || $createdAt === '') {
            return '';
        }

        try {
            $formatted = Carbon::parse($createdAt)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        } catch (\Throwable) {
            return '';
        }

        return $formatted !== '' ? ", {$formatted}" : '';
    }
}
