<?php

namespace App\Services\Mobile;

use App\Support\CheckinTimeColumns;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * Prevents the same equipment QR (scale / printer / inverter) from being active with two teams at once.
 *
 * tb_checkin เก็บอุปกรณ์ทุกชนิดเป็น checkin_type=other + user_id = PK ของตารางต้นทาง
 * (tb_scales / tb_printers / tb_inverters) ซึ่ง PK ชนกันได้ — ต้องแยกชนิดด้วย note/prefix หรือ table
 */
class MobileEquipmentScanGuard
{
    /** @var array<string, list<string>> */
    private const NOTE_PREFIXES_BY_KIND = [
        MobileAssetWorkRouteGuard::KIND_SCALE => ['เครื่องชั่ง'],
        MobileAssetWorkRouteGuard::KIND_PRINTER => ['เครื่องพิมพ์'],
        MobileAssetWorkRouteGuard::KIND_INVERTER => ['UPS/อินเวอร์เตอร์', 'อินเวอร์เตอร์'],
    ];

    /**
     * Morning check-in — block other teams; same driver gets duplicate message.
     */
    public function assertAvailableForCheckIn(
        int $equipmentId,
        string $equipmentLabel,
        int $currentDriverId,
        ?string $equipmentTableOrKind = null,
    ): ?string {
        $holder = $this->activeHolderForEquipment($equipmentId, null, $equipmentTableOrKind);
        if ($holder === null) {
            return null;
        }

        if ((int) ($holder['driver_id'] ?? 0) === $currentDriverId) {
            return $equipmentLabel !== ''
                ? "อุปกรณ์ {$equipmentLabel} สแกนในงานนี้แล้ว"
                : 'อุปกรณ์นี้สแกนในงานนี้แล้ว';
        }

        return $this->formatOtherTeamMessage($holder, $equipmentLabel);
    }

    /**
     * Hospital equipment-on-truck — block only when another team still holds the asset.
     */
    public function assertAvailableForUse(
        int $equipmentId,
        string $equipmentLabel,
        int $currentDriverId,
        ?string $equipmentTableOrKind = null,
    ): ?string {
        $holder = $this->activeHolderForEquipment($equipmentId, null, $equipmentTableOrKind);
        if ($holder === null) {
            return null;
        }

        if ((int) ($holder['driver_id'] ?? 0) === $currentDriverId) {
            return null;
        }

        return $this->formatOtherTeamMessage($holder, $equipmentLabel);
    }

    /**
     * @return array{driver_id: int, driver_name: string, equipment_id: int}|null
     */
    public function activeHolderForEquipment(
        int $equipmentId,
        ?string $date = null,
        ?string $equipmentTableOrKind = null,
    ): ?array {
        if ($equipmentId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return null;
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            return null;
        }

        $today = $date ?? now()->toDateString();
        $kind = $this->normalizeKind($equipmentTableOrKind);

        $base = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'other')
            ->where('user_id', $equipmentId)
            ->whereDate($timeCol, $today);

        $this->applyKindFilter($base, $kind);

        if (! SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $latest = (clone $base)->orderByDesc('id')->first(['id', 'update_by', 'note']);
            if ($latest === null) {
                return null;
            }

            return $this->mapHolder($equipmentId, (int) ($latest->update_by ?? 0));
        }

        $inCount = (clone $base)->where('shift_direction', 'in')->count();
        $outCount = (clone $base)->where('shift_direction', 'out')->count();

        if ($inCount <= $outCount) {
            return null;
        }

        $latestIn = (clone $base)
            ->where('shift_direction', 'in')
            ->orderByDesc('id')
            ->first(['id', 'update_by', 'note']);

        if ($latestIn === null) {
            return null;
        }

        return $this->mapHolder($equipmentId, (int) ($latestIn->update_by ?? 0));
    }

    /**
     * Whether a check-in note belongs to the given equipment kind (scale/printer/inverter).
     */
    public function noteMatchesKind(?string $note, ?string $equipmentTableOrKind): bool
    {
        $kind = $this->normalizeKind($equipmentTableOrKind);
        if ($kind === null) {
            return true;
        }

        $note = trim((string) $note);
        if ($note === '') {
            return false;
        }

        foreach (self::NOTE_PREFIXES_BY_KIND[$kind] ?? [] as $prefix) {
            if ($prefix !== '' && str_starts_with($note, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Match stored check-in row to equipment kind — prefer equipment_kind column, then note prefix.
     */
    public function rowMatchesKind(
        ?string $equipmentKind,
        ?string $note,
        ?string $equipmentTableOrKind,
    ): bool {
        $want = $this->normalizeKind($equipmentTableOrKind);
        if ($want === null) {
            return true;
        }

        $fromRow = $this->kindFromCheckinRow($equipmentKind, $note);
        if ($fromRow !== null) {
            return $fromRow === $want;
        }

        return $this->noteMatchesKind($note, $want);
    }

    public function normalizeKind(?string $equipmentTableOrKind): ?string
    {
        $raw = trim((string) $equipmentTableOrKind);
        if ($raw === '') {
            return null;
        }

        if (isset(self::NOTE_PREFIXES_BY_KIND[$raw])) {
            return $raw;
        }

        return MobileAssetWorkRouteGuard::kindFromEquipmentTable($raw);
    }

    /**
     * Resolve kind from stored check-in row (column, then note prefix).
     */
    public function kindFromCheckinRow(?string $equipmentKind, ?string $note): ?string
    {
        $fromCol = $this->normalizeKind($equipmentKind);
        if ($fromCol !== null) {
            return $fromCol;
        }

        $note = trim((string) $note);
        if ($note === '') {
            return null;
        }

        foreach (self::NOTE_PREFIXES_BY_KIND as $kind => $prefixes) {
            foreach ($prefixes as $prefix) {
                if ($prefix !== '' && str_starts_with($note, $prefix)) {
                    return $kind;
                }
            }
        }

        return null;
    }

    /**
     * data_type ที่ส่งให้แอปมือถือ — แยก scale/printer/inverter เพื่อไม่ให้ PK ชนกันตอน merge
     */
    public function mobileDataTypeForEquipment(?string $equipmentKind, ?string $note): string
    {
        return $this->kindFromCheckinRow($equipmentKind, $note) ?? 'other';
    }

    public function isEquipmentMobileDataType(string $dataType): bool
    {
        $dataType = trim($dataType);

        return $dataType === 'other'
            || isset(self::NOTE_PREFIXES_BY_KIND[$dataType]);
    }

    /**
     * Map mobile data_type back to DB checkin_type + equipment kind.
     *
     * @return array{checkin_type: string, equipment_kind: string|null}
     */
    public function resolveCheckinTypeFromMobileDataType(string $dataType): array
    {
        $dataType = trim($dataType);
        if (in_array($dataType, ['emp', 'car'], true)) {
            return ['checkin_type' => $dataType, 'equipment_kind' => null];
        }

        $kind = $this->normalizeKind($dataType);

        return [
            'checkin_type' => 'other',
            'equipment_kind' => $kind,
        ];
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function applyKindFilter($query, ?string $kind): void
    {
        if ($kind === null) {
            return;
        }

        if (SchemaCache::hasColumn('tb_checkin', 'equipment_kind')) {
            $query->where(function ($q) use ($kind): void {
                $q->where('equipment_kind', $kind);
                if (SchemaCache::hasColumn('tb_checkin', 'note')) {
                    $prefixes = self::NOTE_PREFIXES_BY_KIND[$kind] ?? [];
                    foreach ($prefixes as $prefix) {
                        $q->orWhere(function ($inner) use ($prefix): void {
                            $inner->whereNull('equipment_kind')
                                ->where('note', 'like', $prefix.'%');
                        });
                    }
                }
            });

            return;
        }

        if (! SchemaCache::hasColumn('tb_checkin', 'note')) {
            return;
        }

        $prefixes = self::NOTE_PREFIXES_BY_KIND[$kind] ?? [];
        if ($prefixes === []) {
            return;
        }

        $query->where(function ($q) use ($prefixes): void {
            foreach ($prefixes as $prefix) {
                $q->orWhere('note', 'like', $prefix.'%');
            }
        });
    }

    /**
     * @return array{driver_id: int, driver_name: string, equipment_id: int}
     */
    private function mapHolder(int $equipmentId, int $driverId): array
    {
        $driverName = '';
        if ($driverId > 0 && SchemaCache::hasTable('tb_user')) {
            $user = DB::table('tb_user')->where('id', $driverId)->first(['full_name', 'uname']);
            if ($user !== null) {
                $driverName = trim((string) ($user->full_name ?? $user->uname ?? ''));
            }
        }

        return [
            'equipment_id' => $equipmentId,
            'driver_id' => $driverId,
            'driver_name' => $driverName,
        ];
    }

    /**
     * @param  array{driver_id: int, driver_name: string, equipment_id: int}  $holder
     */
    private function formatOtherTeamMessage(array $holder, string $equipmentLabel): string
    {
        $equip = trim($equipmentLabel) !== '' ? trim($equipmentLabel) : 'อุปกรณ์นี้';
        $driverName = trim((string) ($holder['driver_name'] ?? ''));

        if ($driverName !== '') {
            return "{$equip} ถูกสแกนโดยทีมอื่นแล้ว ({$driverName}) — อุปกรณ์ไม่สามารถอยู่ 2 ทีมพร้อมกันได้";
        }

        return "{$equip} ถูกสแกนโดยทีมอื่นแล้ว — อุปกรณ์ไม่สามารถอยู่ 2 ทีมพร้อมกันได้";
    }
}
