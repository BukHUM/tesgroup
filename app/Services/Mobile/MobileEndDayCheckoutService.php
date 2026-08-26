<?php

namespace App\Services\Mobile;

use App\Support\CheckinTimeColumns;
use App\Support\GeoDistance;
use App\Support\SchemaCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ปิดวัน / เช็คเอาท์อัตโนมัติรายการที่เช็คอินเข้างานวันนี้
 */
class MobileEndDayCheckoutService
{
    /**
     * @return array{
     *   require_equipment_return_scan: bool,
     *   can_end_day: bool,
     *   pending_equipment_count: int,
     *   pending_employee_count: int,
     *   pending_equipment: list<array<string, mixed>>,
     *   pending_employees: list<array<string, mixed>>
     * }
     */
    public function statusForDriver(int $driverUserId): array
    {
        $pending = $this->pendingShiftEntities($driverUserId);

        $pendingEquipment = $pending->filter(
            fn ($row) => in_array($row['checkin_type'], ['car', 'other'], true)
        )->values();
        $pendingEmployees = collect(
            app(MobileTeamCheckoutService::class)->pendingEmployeesForDriver($driverUserId)
        );

        // กด「จบวัน」ได้เสมอ — executeEndDay จะเช็คเอาท์อุปกรณ์/รถ/พนักงานที่ค้างให้อัตโนมัติ
        // สแกนคืนทีละรายการยังทำได้เป็นทางเลือก
        return [
            'require_equipment_return_scan' => false,
            'can_end_day' => true,
            'pending_equipment_count' => $pendingEquipment->count(),
            'pending_employee_count' => $pendingEmployees->count(),
            'pending_equipment' => $pendingEquipment->map(fn ($row) => $this->mapPendingRow($row))->all(),
            'pending_employees' => $pendingEmployees->all(),
        ];
    }

    /**
     * @return array{
     *   checked_out_count: int,
     *   checked_out: list<array<string, mixed>>,
     *   team_checkout_complete: bool
     * }
     */
    public function executeEndDay(
        int $driverUserId,
        ?float $latitude,
        ?float $longitude,
        string $locationText,
    ): array {
        $pending = $this->pendingShiftEntities($driverUserId);
        $checkedOut = [];
        $now = now();

        foreach ($pending as $entity) {
            $insertId = $this->insertCheckoutRow(
                $driverUserId,
                $entity,
                $latitude,
                $longitude,
                $locationText,
                $now,
            );
            if ($insertId > 0) {
                $checkedOut[] = [
                    'id' => $insertId,
                    'checkin_type' => $entity['checkin_type'],
                    'user_id' => $entity['user_id'],
                    'name' => $entity['name'],
                ];
                $this->snapshotAssetLocation(
                    $entity['checkin_type'],
                    (int) $entity['user_id'],
                    $latitude,
                    $longitude,
                    $locationText,
                    $now,
                    'out',
                    null,
                    (string) ($entity['note'] ?? $entity['name'] ?? '') ?: null,
                );
            }
        }

        $teamStatus = app(MobileTeamCheckoutService::class)->statusForDriver($driverUserId);

        return [
            'checked_out_count' => count($checkedOut),
            'checked_out' => $checkedOut,
            'team_checkout_complete' => $teamStatus['complete'],
        ];
    }

    /**
     * @return Collection<int, array{checkin_type: string, user_id: int, name: string, factory_id: ?int, note: ?string}>
     */
    public function pendingShiftEntities(int $driverUserId): Collection
    {
        if ($driverUserId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return collect();
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $today = now()->toDateString();

        $inQuery = DB::table('tb_checkin as c')
            ->where('c.inactive', 0)
            ->whereDate("c.{$timeCol}", $today);

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $inQuery->where('c.shift_direction', 'in');
        }
        if (SchemaCache::hasColumn('tb_checkin', 'update_by')) {
            $inQuery->where('c.update_by', $driverUserId);
        }

        $inSelect = array_values(array_filter([
            'c.id',
            'c.checkin_type',
            SchemaCache::hasColumn('tb_checkin', 'data_type') ? 'c.data_type' : null,
            SchemaCache::hasColumn('tb_checkin', 'equipment_kind') ? 'c.equipment_kind' : null,
            'c.user_id',
            SchemaCache::hasColumn('tb_checkin', 'factory_id') ? 'c.factory_id' : null,
            SchemaCache::hasColumn('tb_checkin', 'note') ? 'c.note' : null,
            "c.{$timeCol} as shift_at",
        ]));

        $inRows = $inQuery
            ->orderBy("c.{$timeCol}")
            ->orderBy('c.id')
            ->get($inSelect);

        $guard = app(MobileEquipmentScanGuard::class);
        $groupedIn = [];
        foreach ($inRows as $row) {
            $type = (string) ($row->checkin_type ?? '');
            if ($type === '' && isset($row->data_type)) {
                $type = (string) ($row->data_type ?? '');
            }
            $uid = (int) ($row->user_id ?? 0);
            if ($uid < 1 || $type === '') {
                continue;
            }
            $equipKind = $type === 'other'
                ? $guard->kindFromCheckinRow(
                    isset($row->equipment_kind) ? (string) $row->equipment_kind : null,
                    isset($row->note) ? (string) $row->note : null,
                )
                : null;
            $key = $equipKind !== null ? "{$type}_{$equipKind}_{$uid}" : "{$type}_{$uid}";
            $groupedIn[$key] = [
                'checkin_type' => $type,
                'user_id' => $uid,
                'name' => $this->resolveEntityName($type, $uid, $row->note ?? null),
                'factory_id' => isset($row->factory_id) ? (int) $row->factory_id : null,
                'note' => $row->note !== null ? (string) $row->note : null,
                'equipment_kind' => $equipKind,
                'in_at' => (string) ($row->shift_at ?? ''),
            ];
        }

        if ($groupedIn === []) {
            return collect();
        }

        $outQuery = DB::table('tb_checkin as c')
            ->where('c.inactive', 0)
            ->whereDate("c.{$timeCol}", $today);

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $outQuery->where('c.shift_direction', 'out');
        }

        $outSelect = [
            'c.checkin_type',
            'c.user_id',
            'c.note',
            "c.{$timeCol} as shift_at",
        ];
        if (SchemaCache::hasColumn('tb_checkin', 'equipment_kind')) {
            $outSelect[] = 'c.equipment_kind';
        }

        // เที่ยว 2 วันเดียวกัน: in → out → in ใหม่ — นับ pending เมื่อ in ล่าสุดอยู่หลัง out ล่าสุด
        $latestOutAt = [];
        foreach ($outQuery->orderBy("c.{$timeCol}")->orderBy('c.id')->get($outSelect) as $row) {
            $type = (string) ($row->checkin_type ?? '');
            $uid = (int) ($row->user_id ?? 0);
            if ($uid < 1 || $type === '') {
                continue;
            }
            $equipKind = $type === 'other'
                ? $guard->kindFromCheckinRow(
                    isset($row->equipment_kind) ? (string) $row->equipment_kind : null,
                    isset($row->note) ? (string) $row->note : null,
                )
                : null;
            $key = $equipKind !== null ? "{$type}_{$equipKind}_{$uid}" : "{$type}_{$uid}";
            $latestOutAt[$key] = (string) ($row->shift_at ?? '');
        }

        return collect($groupedIn)
            ->filter(function (array $entity, string $key) use ($latestOutAt) {
                if (! isset($latestOutAt[$key])) {
                    return true;
                }
                $inAt = (string) ($entity['in_at'] ?? '');
                $outAt = (string) $latestOutAt[$key];
                if ($inAt === '' || $outAt === '') {
                    return $inAt !== '';
                }

                return strcmp($inAt, $outAt) > 0;
            })
            ->map(function (array $entity) {
                unset($entity['in_at']);

                return $entity;
            })
            ->values();
    }

    /**
     * ปิดรถค้างจากเที่ยวก่อน ก่อนสแกนรถเริ่มเที่ยวใหม่ในวันเดียวกัน
     *
     * รถที่เช็คอินก่อนเวลาเช็คเอาท์จาก รพ. ล่าสุดเป็นรถของเที่ยวที่จบแล้ว
     * ส่วนรถที่เช็คอินหลังเวลานั้นเป็นรถของเที่ยวปัจจุบันและต้องคงกฎรถคันเดียวไว้
     */
    public function releasePreviousTripCars(
        int $driverUserId,
        ?float $latitude,
        ?float $longitude,
        string $locationText,
    ): int {
        if (
            $driverUserId < 1
            || ! SchemaCache::hasTable('tb_transaction')
            || ! SchemaCache::hasColumn('tb_transaction', 'hospital_checked_out_at')
        ) {
            return 0;
        }

        $latestHospitalCheckout = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->where('driver_id', $driverUserId)
            ->whereDate('doc_date', now()->toDateString())
            ->whereNotNull('hospital_checked_out_at')
            ->max('hospital_checked_out_at');

        if (empty($latestHospitalCheckout)) {
            return 0;
        }

        $released = 0;
        $now = now();
        foreach (
            $this->pendingShiftEntities($driverUserId)
                ->where('checkin_type', 'car')
                ->values() as $entity
        ) {
            $carCheckinAt = $this->latestCarCheckinAt(
                $driverUserId,
                (int) ($entity['user_id'] ?? 0),
            );
            if (
                $carCheckinAt === null
                || strcmp($carCheckinAt, (string) $latestHospitalCheckout) > 0
            ) {
                continue;
            }

            $insertId = $this->insertCheckoutRow(
                $driverUserId,
                $entity,
                $latitude,
                $longitude,
                $locationText,
                $now,
            );
            if ($insertId < 1) {
                continue;
            }

            $released++;
            $this->snapshotAssetLocation(
                'car',
                (int) $entity['user_id'],
                $latitude,
                $longitude,
                $locationText,
                $now,
                'out',
            );
        }

        return $released;
    }

    private function latestCarCheckinAt(int $driverUserId, int $carId): ?string
    {
        if ($carId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return null;
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $query = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'car')
            ->where('user_id', $carId)
            ->whereDate($timeCol, now()->toDateString());

        if (SchemaCache::hasColumn('tb_checkin', 'update_by')) {
            $query->where('update_by', $driverUserId);
        }
        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $query->where('shift_direction', 'in');
        }

        $value = $query->max($timeCol);

        return $value !== null ? (string) $value : null;
    }

    /**
     * @param  array{checkin_type: string, user_id: int, name: string, factory_id: ?int, note: ?string}  $entity
     */
    private function insertCheckoutRow(
        int $driverUserId,
        array $entity,
        ?float $latitude,
        ?float $longitude,
        string $locationText,
        \DateTimeInterface $now,
    ): int {
        $insert = CheckinTimeColumns::applyTimestamp([
            'inactive' => 0,
            'user_id' => $entity['user_id'],
            'checkin_type' => $entity['checkin_type'],
            'latitude' => $latitude,
            'longitude' => $longitude,
            'location' => mb_substr($locationText, 0, 255),
            'update_by' => $driverUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ], $now);

        if (SchemaCache::hasColumn('tb_checkin', 'transaction_id')) {
            $insert['transaction_id'] = null;
        }
        if (SchemaCache::hasColumn('tb_checkin', 'note')) {
            $insert['note'] = $entity['note'];
        }
        if (SchemaCache::hasColumn('tb_checkin', 'chk_address')) {
            $insert['chk_address'] = mb_substr($locationText, 0, 255);
        }
        if (SchemaCache::hasColumn('tb_checkin', 'data_type')) {
            $insert['data_type'] = $entity['checkin_type'];
        }
        if ($entity['checkin_type'] === 'other'
            && SchemaCache::hasColumn('tb_checkin', 'equipment_kind')) {
            $kind = app(MobileEquipmentScanGuard::class)->kindFromCheckinRow(
                isset($entity['equipment_kind']) ? (string) $entity['equipment_kind'] : null,
                isset($entity['note']) ? (string) $entity['note'] : null,
            );
            if ($kind !== null) {
                $insert['equipment_kind'] = $kind;
            }
        }
        if (($entity['factory_id'] ?? 0) > 0 && SchemaCache::hasColumn('tb_checkin', 'factory_id')) {
            $insert['factory_id'] = $entity['factory_id'];
        }
        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $insert['shift_direction'] = 'out';
        }

        return (int) DB::table('tb_checkin')->insertGetId($insert);
    }

    private function snapshotAssetLocation(
        string $checkinType,
        int $assetId,
        ?float $latitude,
        ?float $longitude,
        string $locationText,
        \DateTimeInterface $at,
        string $direction = 'out',
        ?string $equipmentTable = null,
        ?string $equipmentNote = null,
    ): void {
        $table = match ($checkinType) {
            'car' => 'tb_car',
            'other' => $this->resolveEquipmentTable($assetId, $equipmentTable, $equipmentNote),
            default => null,
        };

        if ($table === null || ! SchemaCache::hasTable($table)) {
            return;
        }

        $payload = [];
        if ($direction === 'in') {
            if (SchemaCache::hasColumn($table, 'last_mobile_checkin_at')) {
                $payload['last_mobile_checkin_at'] = $at;
            }
            if (SchemaCache::hasColumn($table, 'last_mobile_scan_status')) {
                $payload['last_mobile_scan_status'] = 'checkin';
            }
        } else {
            if (SchemaCache::hasColumn($table, 'last_mobile_checkout_at')) {
                $payload['last_mobile_checkout_at'] = $at;
            }
            if (SchemaCache::hasColumn($table, 'last_mobile_scan_status')) {
                $payload['last_mobile_scan_status'] = 'checkout';
            }
        }
        if (SchemaCache::hasColumn($table, 'last_mobile_latitude') && $latitude !== null) {
            $payload['last_mobile_latitude'] = $latitude;
        }
        if (SchemaCache::hasColumn($table, 'last_mobile_longitude') && $longitude !== null) {
            $payload['last_mobile_longitude'] = $longitude;
        }
        if (SchemaCache::hasColumn($table, 'last_mobile_location') && $locationText !== '') {
            $payload['last_mobile_location'] = mb_substr($locationText, 0, 255);
        }

        if ($payload === []) {
            return;
        }

        if (SchemaCache::hasColumn($table, 'updated_at')) {
            $payload['updated_at'] = $at;
        }

        DB::table($table)->where('id', $assetId)->update($payload);
    }

    private function resolveEquipmentTable(
        int $assetId,
        ?string $preferredTable = null,
        ?string $equipmentNote = null,
    ): ?string {
        $preferred = trim((string) $preferredTable);
        if ($preferred !== ''
            && SchemaCache::hasTable($preferred)
            && DB::table($preferred)->where('id', $assetId)->exists()) {
            return $preferred;
        }

        $guard = app(MobileEquipmentScanGuard::class);
        foreach (
            [
                MobileAssetWorkRouteGuard::KIND_INVERTER => 'tb_inverters',
                MobileAssetWorkRouteGuard::KIND_PRINTER => 'tb_printers',
                MobileAssetWorkRouteGuard::KIND_SCALE => 'tb_scales',
            ] as $kindKey => $table
        ) {
            if ($equipmentNote !== null
                && $equipmentNote !== ''
                && $guard->noteMatchesKind($equipmentNote, $kindKey)
                && SchemaCache::hasTable($table)
                && DB::table($table)->where('id', $assetId)->exists()
            ) {
                return $table;
            }
        }

        foreach (['tb_inverters', 'tb_printers', 'tb_scales'] as $table) {
            if (SchemaCache::hasTable($table) && DB::table($table)->where('id', $assetId)->exists()) {
                return $table;
            }
        }

        return null;
    }

    private function resolveEntityName(string $type, int $userId, ?string $note): string
    {
        if ($type === 'emp' && SchemaCache::hasTable('tb_user')) {
            $user = DB::table('tb_user')->where('id', $userId)->first(['full_name', 'uname']);

            return trim((string) ($user->full_name ?? $user->uname ?? "พนักงาน #{$userId}"));
        }

        if ($type === 'car' && SchemaCache::hasTable('tb_car')) {
            $car = DB::table('tb_car')->where('id', $userId)->first(['car_no']);

            return trim((string) ($car->car_no ?? "รถ #{$userId}"));
        }

        if ($note !== null && trim($note) !== '') {
            return trim($note);
        }

        return $type === 'other' ? "อุปกรณ์ #{$userId}" : "#{$userId}";
    }

    /**
     * @param  array{checkin_type: string, user_id: int, name: string}  $row
     * @return array<string, mixed>
     */
    private function mapPendingRow(array $row): array
    {
        return [
            'checkin_type' => $row['checkin_type'],
            'user_id' => (string) $row['user_id'],
            'name' => $row['name'],
        ];
    }

    public function recordManualCheckoutLocation(
        string $checkinType,
        int $assetId,
        ?float $latitude,
        ?float $longitude,
        string $locationText,
        ?string $equipmentTable = null,
        ?string $equipmentNote = null,
    ): void {
        $this->snapshotAssetLocation(
            $checkinType,
            $assetId,
            GeoDistance::parseCoordinate($latitude),
            GeoDistance::parseCoordinate($longitude),
            $locationText,
            now(),
            'out',
            $equipmentTable,
            $equipmentNote,
        );
    }

    public function recordCheckinScanLocation(
        string $checkinType,
        int $assetId,
        ?float $latitude,
        ?float $longitude,
        string $locationText,
        ?string $equipmentTable = null,
        ?string $equipmentNote = null,
    ): void {
        $this->snapshotAssetLocation(
            $checkinType,
            $assetId,
            $latitude,
            $longitude,
            $locationText,
            now(),
            'in',
            $equipmentTable,
            $equipmentNote,
        );
    }
}
