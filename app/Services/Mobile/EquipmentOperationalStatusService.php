<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Support\CheckinTimeColumns;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Unified operational status for tanks and mobile equipment (scales, printers, inverters).
 */
class EquipmentOperationalStatusService
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_ON_TRUCK = 'on_truck';
    public const STATUS_AT_CUSTOMER = 'at_customer';
    public const STATUS_AT_FACTORY = 'at_factory';
    public const STATUS_HELD_BY_TEAM = 'held_by_team';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_INACTIVE = 'inactive';

    public function __construct(
        private readonly MobileTankQrResolver $tankResolver,
        private readonly MobileEquipmentQrResolver $equipmentResolver,
        private readonly MobileEquipmentScanGuard $equipmentGuard,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function resolveByQr(string $qr): ?array
    {
        $qr = trim($qr);
        if ($qr === '') {
            return null;
        }

        $tank = $this->tankResolver->findActiveByQrcode($qr);
        if ($tank !== null) {
            return $this->forTank((int) $tank->id, $qr, $tank);
        }

        $lookup = $this->equipmentResolver->lookup($qr);
        if ($lookup['found'] ?? false) {
            return $this->forEquipmentTable(
                (string) $lookup['table'],
                (int) $lookup['id'],
                $qr,
            );
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function forTank(int $tankId, ?string $qr = null, ?object $tankRow = null): array
    {
        $tankRow ??= DB::table('tb_tank_qrcde')->where('id', $tankId)->first();
        if ($tankRow === null) {
            return $this->emptyPayload(self::STATUS_INACTIVE, 'ไม่พบในระบบ');
        }

        if ((int) ($tankRow->inactive ?? 0) !== 0) {
            return $this->emptyPayload(self::STATUS_INACTIVE, 'หยุดใช้งาน');
        }

        $qr ??= trim((string) ($tankRow->qrcode ?? $tankRow->tank_code ?? ''));

        $activeScan = $this->findActiveTankScan($tankId, $qr);
        if ($activeScan !== null) {
            $group = (string) ($activeScan->dt_group ?? '');
            $status = match ($group) {
                'car' => self::STATUS_ON_TRUCK,
                'hos' => self::STATUS_AT_CUSTOMER,
                'fac' => self::STATUS_AT_FACTORY,
                default => self::STATUS_AVAILABLE,
            };

            return $this->buildTankPayload($status, $activeScan, $tankId, $qr);
        }

        $weighed = $this->findActiveWeighedLine($tankId, $qr);
        if ($weighed !== null) {
            return $this->buildWeighedPayload($weighed, $tankId, $qr);
        }

        return $this->buildAvailablePayload($tankId, $qr);
    }

    /**
     * @return array<string, mixed>
     */
    public function forEquipmentTable(string $table, int $equipmentId, ?string $qr = null): array
    {
        if (! SchemaCache::hasTable($table)) {
            return $this->emptyPayload(self::STATUS_INACTIVE, 'ไม่พบในระบบ');
        }

        $row = DB::table($table)->where('id', $equipmentId)->first();
        if ($row === null) {
            return $this->emptyPayload(self::STATUS_INACTIVE, 'ไม่พบในระบบ');
        }

        $masterStatus = (string) ($row->status ?? 'active');
        if ($masterStatus === 'maintenance') {
            return $this->emptyPayload(self::STATUS_MAINTENANCE, 'ซ่อมบำรุง', $this->lastEquipmentScanMeta($table, $row));
        }
        if ($masterStatus === 'inactive') {
            return $this->emptyPayload(self::STATUS_INACTIVE, 'หยุดใช้งาน', $this->lastEquipmentScanMeta($table, $row));
        }

        $holder = $this->equipmentGuard->activeHolderForEquipment($equipmentId, null, $table);
        if ($holder !== null) {
            $lastScan = $this->lastEquipmentCheckinRow($equipmentId, $table);

            return [
                'status' => self::STATUS_HELD_BY_TEAM,
                'status_label' => 'ถูกทีมถืออยู่',
                'last_scan_at' => $this->formatTimestamp($lastScan?->created_at ?? $row->last_mobile_checkout_at ?? null),
                'last_scan_location' => $this->locationFromCheckin($lastScan) ?? $this->locationFromMaster($row),
                'holder' => [
                    'driver_id' => (int) ($holder['driver_id'] ?? 0),
                    'driver_name' => (string) ($holder['driver_name'] ?? ''),
                    'transaction_id' => null,
                ],
                'equipment_type' => $this->equipmentTypeFromTable($table),
                'equipment_id' => $equipmentId,
                'qr' => $qr ?? (string) ($row->qr_code ?? ''),
            ];
        }

        $meta = $this->lastEquipmentScanMeta($table, $row);

        return [
            'status' => self::STATUS_AVAILABLE,
            'status_label' => 'พร้อมใช้งาน',
            'last_scan_at' => $meta['last_scan_at'] ?? null,
            'last_scan_location' => $meta['last_scan_location'] ?? null,
            'holder' => null,
            'equipment_type' => $this->equipmentTypeFromTable($table),
            'equipment_id' => $equipmentId,
            'qr' => $qr ?? (string) ($row->qr_code ?? ''),
        ];
    }

    private function equipmentTypeFromTable(string $table): string
    {
        return match ($table) {
            'tb_inverters' => 'inverter',
            'tb_printers' => 'printer',
            default => 'scale',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTankPayload(string $status, object $scan, int $tankId, string $qr): array
    {
        $lastScan = $this->findLatestTankScan($tankId, $qr);

        return [
            'status' => $status,
            'status_label' => $this->statusLabel($status),
            'last_scan_at' => $this->formatTimestamp($lastScan?->created_at ?? $scan->created_at ?? null),
            'last_scan_location' => $this->locationFromTankScan($lastScan ?? $scan),
            'holder' => $this->holderFromTankScan($scan),
            'equipment_type' => 'tank',
            'equipment_id' => $tankId,
            'qr' => $qr,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildWeighedPayload(object $weighed, int $tankId, string $qr): array
    {
        return [
            'status' => self::STATUS_AT_CUSTOMER,
            'status_label' => 'ชั่งน้ำหนักแล้ว',
            'last_scan_at' => $this->formatTimestamp($weighed->created_at ?? null),
            'last_scan_location' => [
                'label' => filled($weighed->hospital_name ?? null)
                    ? 'โรงพยาบาล '.trim((string) $weighed->hospital_name)
                    : 'โรงพยาบาล',
                'lat' => null,
                'lng' => null,
            ],
            'holder' => [
                'driver_name' => null,
                'transaction_id' => (int) ($weighed->transaction_id ?? 0),
            ],
            'equipment_type' => 'tank',
            'equipment_id' => $tankId,
            'qr' => $qr,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAvailablePayload(int $tankId, string $qr): array
    {
        $lastScan = $this->findLatestTankScan($tankId, $qr);

        return [
            'status' => self::STATUS_AVAILABLE,
            'status_label' => 'พร้อมใช้งาน',
            'last_scan_at' => $this->formatTimestamp($lastScan?->created_at ?? null),
            'last_scan_location' => $lastScan ? $this->locationFromTankScan($lastScan) : null,
            'holder' => null,
            'equipment_type' => 'tank',
            'equipment_id' => $tankId,
            'qr' => $qr,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $meta
     * @return array<string, mixed>
     */
    private function emptyPayload(string $status, string $label, ?array $meta = null): array
    {
        return [
            'status' => $status,
            'status_label' => $label,
            'last_scan_at' => $meta['last_scan_at'] ?? null,
            'last_scan_location' => $meta['last_scan_location'] ?? null,
            'holder' => null,
            'equipment_type' => null,
            'equipment_id' => null,
            'qr' => null,
        ];
    }

    private function findActiveTankScan(int $tankId, string $qr): ?object
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return null;
        }

        $q = DB::table('tb_tank_no_scan as s')
            ->leftJoin('tb_hospital as h', 'h.id', '=', 's.group_id')
            ->leftJoin('tb_factory as f', 'f.id', '=', 's.group_id')
            ->leftJoin('tb_car as c', 'c.id', '=', 's.group_id')
            ->where('s.inactive', 0)
            ->whereIn('s.dt_group', ['car', 'hos', 'fac'])
            ->orderByDesc('s.id')
            ->select([
                's.*',
                'h.hospital_name',
                'f.full_name as factory_name',
                'c.car_no',
            ]);

        $this->applyTankIdentity($q, 's', $tankId, $qr);

        return $q->first();
    }

    private function findLatestTankScan(int $tankId, string $qr): ?object
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return null;
        }

        $q = DB::table('tb_tank_no_scan as s')
            ->leftJoin('tb_hospital as h', 'h.id', '=', 's.group_id')
            ->leftJoin('tb_factory as f', 'f.id', '=', 's.group_id')
            ->leftJoin('tb_car as c', 'c.id', '=', 's.group_id')
            ->orderByDesc('s.id')
            ->select([
                's.*',
                'h.hospital_name',
                'f.full_name as factory_name',
                'c.car_no',
            ]);

        $this->applyTankIdentity($q, 's', $tankId, $qr);

        return $q->first();
    }

    private function findActiveWeighedLine(int $tankId, string $qr): ?object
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
            ->select(['d.transaction_id', 'd.created_at', 'h.hospital_name']);

        $this->applyTankIdentity($q, 'd', $tankId, $qr, true);

        return $q->first();
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function applyTankIdentity($query, string $alias, int $tankId, string $qr, bool $isDtl = false): void
    {
        $query->where(function ($w) use ($alias, $tankId, $qr, $isDtl): void {
            if ($tankId > 0) {
                $w->where("{$alias}.qr_id", $tankId);
            }
            if ($qr === '') {
                return;
            }
            if ($isDtl) {
                if (SchemaCache::hasColumn('tb_transaction_dtl', 'qrcode')) {
                    $tankId > 0 ? $w->orWhere("{$alias}.qrcode", $qr) : $w->where("{$alias}.qrcode", $qr);
                }

                return;
            }
            if ($tankId > 0) {
                $w->orWhere("{$alias}.qr", $qr);

                return;
            }
            $w->where("{$alias}.qr", $qr);
        });
    }

    /**
     * @return array{label: string, lat: float|null, lng: float|null}|null
     */
    private function locationFromTankScan(object $scan): ?array
    {
        $group = (string) ($scan->dt_group ?? '');
        $label = match ($group) {
            'car' => filled($scan->car_no ?? null)
                ? 'รถ '.trim((string) $scan->car_no)
                : 'บนรถ',
            'hos' => filled($scan->hospital_name ?? null)
                ? 'โรงพยาบาล '.trim((string) $scan->hospital_name)
                : 'โรงพยาบาล',
            'fac' => filled($scan->factory_name ?? null)
                ? 'โรงกำจัด '.trim((string) $scan->factory_name)
                : 'โรงกำจัด',
            default => null,
        };

        if ($label === null) {
            return null;
        }

        return [
            'label' => $label,
            'lat' => $this->nullableFloat($scan->latitude ?? null),
            'lng' => $this->nullableFloat($scan->longitude ?? null),
        ];
    }

    /**
     * @return array{driver_name: string|null, transaction_id: int|null}
     */
    private function holderFromTankScan(object $scan): array
    {
        return [
            'driver_name' => null,
            'transaction_id' => (int) ($scan->tn_id ?? 0) ?: null,
        ];
    }

    private function lastEquipmentCheckinRow(int $equipmentId, ?string $equipmentTable = null): ?object
    {
        if (! SchemaCache::hasTable('tb_checkin')) {
            return null;
        }

        $query = DB::table('tb_checkin')
            ->where('checkin_type', 'other')
            ->where('user_id', $equipmentId);

        $kind = app(MobileEquipmentScanGuard::class)->normalizeKind($equipmentTable);
        if ($kind !== null && SchemaCache::hasColumn('tb_checkin', 'note')) {
            $guard = app(MobileEquipmentScanGuard::class);
            // Filter in PHP for portability with rowMatchesKind (kind column + note prefix).
            $rows = (clone $query)->orderByDesc('id')->limit(20)->get();
            foreach ($rows as $row) {
                if ($guard->rowMatchesKind(
                    isset($row->equipment_kind) ? (string) $row->equipment_kind : null,
                    isset($row->note) ? (string) $row->note : null,
                    $kind,
                )) {
                    return $row;
                }
            }

            return null;
        }

        return $query->orderByDesc('id')->first();
    }

    /**
     * @return array{last_scan_at: string|null, last_scan_location: array<string, mixed>|null}
     */
    private function lastEquipmentScanMeta(string $table, object $row): array
    {
        $checkin = $this->lastEquipmentCheckinRow((int) $row->id, $table);

        $at = $checkin?->created_at
            ?? ($row->last_mobile_checkout_at ?? null)
            ?? ($row->updated_at ?? null);

        return [
            'last_scan_at' => $this->formatTimestamp($at),
            'last_scan_location' => $this->locationFromCheckin($checkin) ?? $this->locationFromMaster($row),
        ];
    }

    /**
     * @return array{label: string, lat: float|null, lng: float|null}|null
     */
    private function locationFromCheckin(?object $checkin): ?array
    {
        if ($checkin === null) {
            return null;
        }

        $label = trim((string) ($checkin->location ?? $checkin->onsite ?? ''));
        if ($label === '' && SchemaCache::hasColumn('tb_checkin', 'latitude')) {
            $lat = $this->nullableFloat($checkin->latitude ?? null);
            $lng = $this->nullableFloat($checkin->longitude ?? null);
            if ($lat !== null && $lng !== null) {
                $label = sprintf('%.5f, %.5f', $lat, $lng);
            }
        }

        if ($label === '') {
            return null;
        }

        return [
            'label' => $label,
            'lat' => $this->nullableFloat($checkin->latitude ?? null),
            'lng' => $this->nullableFloat($checkin->longitude ?? null),
        ];
    }

    /**
     * @return array{label: string, lat: float|null, lng: float|null}|null
     */
    private function locationFromMaster(object $row): ?array
    {
        $label = trim((string) ($row->last_mobile_location ?? ''));
        $lat = $this->nullableFloat($row->last_mobile_latitude ?? null);
        $lng = $this->nullableFloat($row->last_mobile_longitude ?? null);

        if ($label === '' && $lat === null) {
            return null;
        }

        return [
            'label' => $label !== '' ? $label : ($lat !== null ? sprintf('%.5f, %.5f', $lat, $lng) : ''),
            'lat' => $lat,
            'lng' => $lng,
        ];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_ON_TRUCK => 'อยู่บนรถ',
            self::STATUS_AT_CUSTOMER => 'วางที่ลูกค้าแล้ว',
            self::STATUS_AT_FACTORY => 'คืนโรงกำจัดแล้ว',
            self::STATUS_HELD_BY_TEAM => 'ถูกทีมถืออยู่',
            self::STATUS_MAINTENANCE => 'ซ่อมบำรุง',
            self::STATUS_INACTIVE => 'หยุดใช้งาน',
            default => 'พร้อมใช้งาน',
        };
    }

    private function formatTimestamp(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->timezone(config('app.timezone'))->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
