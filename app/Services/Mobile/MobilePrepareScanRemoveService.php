<?php

namespace App\Services\Mobile;

use App\Support\CheckinTimeColumns;
use App\Support\DriverWeighCompleteScope;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * ลบรายการสแกนหน้าเช็คอินเตรียมงาน — ได้เฉพาะก่อนเริ่มเดินทาง/เก็บขน
 */
class MobilePrepareScanRemoveService
{
    public const KIND_CHECKIN = 'checkin';

    public const KIND_TANK = 'tank';

    /** ลบถังเตรียมงานบนรถทั้งหมด (tn_id=-1) */
    public const KIND_TANK_CLEAR = 'tank_clear';

    /**
     * @return array{ok: bool, message: string, collection_locked?: bool}
     */
    public function remove(int $driverId, string $kind, array $payload): array
    {
        if ($driverId < 1) {
            return ['ok' => false, 'message' => 'ไม่พบผู้ใช้'];
        }

        if ($this->driverHasStartedCollection($driverId)) {
            return [
                'ok' => false,
                'message' => 'เริ่มเก็บขนแล้ว — ไม่สามารถลบหรือแก้ไขรายการสแกนได้',
                'collection_locked' => true,
            ];
        }

        return match ($kind) {
            self::KIND_CHECKIN => $this->removeCheckin($driverId, $payload),
            self::KIND_TANK => $this->removePrepareTank($driverId, $payload),
            self::KIND_TANK_CLEAR => $this->clearPrepareTanksOnCarForDriver($driverId, $payload),
            default => ['ok' => false, 'message' => 'ชนิดรายการไม่ถูกต้อง'],
        };
    }

    /**
     * มีรายการของวันนี้ที่เริ่มเดินทางหรือเช็คอินหน้างานแล้วหรือไม่
     *
     * ล็อกเฉพาะงานวันนี้ — งานค้างวันก่อนที่เริ่มแล้วแต่ยังไม่จบ ไม่ควรบล็อกสแกนเตรียมงานวันใหม่
     * (สวิตช์ mobile_block_today_when_backlog_pending คนละเรื่อง: ซ่อนรายการวันนี้ ไม่ได้ล็อกสแกน)
     *
     * หลังเช็คเอาท์ครบกะ (ไม่มีรายการเข้างานค้าง) ปลดล็อกให้เริ่มเที่ยวถัดไปได้
     * แม้รายการเที่ยวแรกของวันนี้ยังรออนุมัติโรงกำจัด (completed_at ยังว่าง)
     *
     * เที่ยวที่คนขับชั่งทั้งคันเสร็จแล้วก็ไม่ล็อกด้วย — พอสแกนบัตรเริ่มเที่ยวถัดไป
     * จะมีรายการเข้างานค้างทันที ถ้าไม่ตัดเที่ยวที่เสร็จแล้วออก งานเที่ยวก่อนที่
     * รออนุมัติโรงกำจัดจะกลับมาล็อกปุ่มสแกนของเที่ยวใหม่
     */
    public function driverHasStartedCollection(int $driverId): bool
    {
        if ($driverId < 1 || ! SchemaCache::hasTable('tb_transaction')) {
            return false;
        }

        if (! $this->driverHasOpenShiftCheckin($driverId)) {
            return false;
        }

        $query = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->where('driver_id', $driverId)
            ->whereNull('completed_at');

        if (SchemaCache::hasColumn('tb_transaction', 'doc_date')) {
            $query->whereDate('doc_date', now()->toDateString());
        }

        $hasLockColumn = false;
        $query->where(function ($q) use (&$hasLockColumn) {
            if (SchemaCache::hasColumn('tb_transaction', 'departure_started_at')) {
                $hasLockColumn = true;
                $q->orWhereNotNull('departure_started_at');
            }
            if (SchemaCache::hasColumn('tb_transaction', 'checked_in_at')) {
                $hasLockColumn = true;
                $q->orWhereNotNull('checked_in_at');
            }
            if (SchemaCache::hasColumn('tb_transaction', 'factory_checked_in_at')) {
                $hasLockColumn = true;
                $q->orWhereNotNull('factory_checked_in_at');
            }
        });

        if (! $hasLockColumn) {
            return false;
        }

        DriverWeighCompleteScope::excludeCompleted($query);

        return $query->exists();
    }

    /**
     * ยังมีรายการเช็คอินเข้างานวันนี้ที่ยังไม่เช็คเอาท์หรือไม่
     */
    private function driverHasOpenShiftCheckin(int $driverId): bool
    {
        if ($driverId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return true;
        }

        $timeCol = CheckinTimeColumns::primary();
        $inQuery = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->whereDate($timeCol, now()->toDateString());

        if (SchemaCache::hasColumn('tb_checkin', 'update_by')) {
            $inQuery->where('update_by', $driverId);
        }

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $inQuery->where('shift_direction', 'in');
        }

        $inRows = $inQuery->get(['checkin_type', 'user_id']);
        if ($inRows->isEmpty()) {
            return false;
        }

        if (! SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            return true;
        }

        $outKeys = [];
        $outQuery = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->whereDate($timeCol, now()->toDateString())
            ->where('shift_direction', 'out');
        if (SchemaCache::hasColumn('tb_checkin', 'update_by')) {
            $outQuery->where('update_by', $driverId);
        }
        foreach ($outQuery->get(['checkin_type', 'user_id']) as $row) {
            $type = trim((string) ($row->checkin_type ?? ''));
            $uid = (int) ($row->user_id ?? 0);
            if ($type !== '' && $uid > 0) {
                $outKeys[$type.'_'.$uid] = true;
            }
        }

        foreach ($inRows as $row) {
            $type = trim((string) ($row->checkin_type ?? ''));
            $uid = (int) ($row->user_id ?? 0);
            if ($type === '' || $uid < 1) {
                continue;
            }
            if (! isset($outKeys[$type.'_'.$uid])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, message: string, collection_locked?: bool}
     */
    private function removeCheckin(int $driverId, array $payload): array
    {
        if (! SchemaCache::hasTable('tb_checkin')) {
            return ['ok' => false, 'message' => 'ระบบเช็คอินยังไม่พร้อม'];
        }

        $dataType = trim((string) ($payload['data_type'] ?? ''));
        $entityId = (int) ($payload['user_id'] ?? 0);
        $resolved = app(MobileEquipmentScanGuard::class)
            ->resolveCheckinTypeFromMobileDataType($dataType);
        $checkinType = $resolved['checkin_type'];
        $equipmentKind = $resolved['equipment_kind'];

        if (! in_array($checkinType, ['emp', 'car', 'other'], true) || $entityId < 1) {
            return ['ok' => false, 'message' => 'ข้อมูลรายการไม่ครบ'];
        }

        $timeCol = CheckinTimeColumns::primary();
        $query = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('update_by', $driverId)
            ->where('user_id', $entityId)
            ->where('checkin_type', $checkinType);

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $query->where('shift_direction', 'in');
        }

        if (SchemaCache::hasColumn('tb_checkin', $timeCol)) {
            $query->whereDate($timeCol, now()->toDateString());
        }

        $select = ['id', 'note'];
        if (SchemaCache::hasColumn('tb_checkin', 'equipment_kind')) {
            $select[] = 'equipment_kind';
        }

        $guard = app(MobileEquipmentScanGuard::class);
        $ids = [];
        foreach ($query->orderByDesc('id')->limit(20)->get($select) as $candidate) {
            if ($checkinType === 'other' && $equipmentKind !== null) {
                $rowKind = $guard->kindFromCheckinRow(
                    isset($candidate->equipment_kind) ? (string) $candidate->equipment_kind : null,
                    isset($candidate->note) ? (string) $candidate->note : null,
                );
                if ($rowKind !== $equipmentKind) {
                    continue;
                }
            }
            $ids[] = (int) $candidate->id;
        }
        if ($ids === []) {
            return ['ok' => false, 'message' => 'ไม่พบรายการสแกนที่ลบได้'];
        }

        $clearedTanks = 0;
        if ($checkinType === 'car') {
            // เคลียร์ถังเตรียมงานบนรถก่อนลบรถ — รวมถังค้างที่แอปไม่แสดง
            $clearedTanks = $this->clearPrepareTanksOnCar($entityId);
        }

        $now = now();
        DB::table('tb_checkin')
            ->whereIn('id', $ids)
            ->update([
                'inactive' => 1,
                'updated_at' => $now,
            ]);

        $label = match ($dataType) {
            'emp' => 'พนักงาน',
            'car' => 'รถ',
            default => 'อุปกรณ์',
        };

        $message = "ลบ{$label}ออกจากรายการสแกนแล้ว";
        if ($dataType === 'car' && $clearedTanks > 0) {
            $message = "ลบรถและถังขึ้นรถ {$clearedTanks} ใบแล้ว";
        }

        return [
            'ok' => true,
            'message' => $message,
            'cleared_tanks' => $clearedTanks,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, message: string, collection_locked?: bool}
     */
    private function removePrepareTank(int $driverId, array $payload): array
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return ['ok' => false, 'message' => 'ระบบถังยังไม่พร้อม'];
        }

        $rowId = (int) ($payload['id'] ?? 0);
        $qr = trim((string) ($payload['qr'] ?? ''));
        $carId = (int) ($payload['car_id'] ?? 0);

        $base = DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'car')
            ->where('tn_id', -1);

        if ($rowId > 0) {
            $base->where('id', $rowId);
        } elseif ($qr !== '') {
            $base->where('qr', $qr);
            if ($carId > 0) {
                $base->where('group_id', $carId);
            }
        } else {
            return ['ok' => false, 'message' => 'ข้อมูลถังไม่ครบ'];
        }

        $row = null;
        if (SchemaCache::hasColumn('tb_tank_no_scan', 'update_by')) {
            $row = (clone $base)->where('update_by', $driverId)->orderByDesc('id')->first();
        }
        $row ??= $base->orderByDesc('id')->first();

        if ($row === null) {
            return ['ok' => false, 'message' => 'ไม่พบถังในรายการขึ้นรถ'];
        }

        DB::table('tb_tank_no_scan')
            ->where('id', (int) $row->id)
            ->update([
                'inactive' => 1,
                'updated_at' => now(),
            ]);

        return ['ok' => true, 'message' => 'ลบถังออกจากรถแล้ว'];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, message: string, collection_locked?: bool, cleared_tanks?: int}
     */
    private function clearPrepareTanksOnCarForDriver(int $driverId, array $payload): array
    {
        $carId = (int) ($payload['car_id'] ?? $payload['user_id'] ?? 0);
        if ($carId < 1) {
            return ['ok' => false, 'message' => 'ไม่พบรหัสรถ'];
        }

        $cleared = $this->clearPrepareTanksOnCar($carId);
        if ($cleared < 1) {
            return ['ok' => true, 'message' => 'ไม่มีถังขึ้นรถที่ต้องลบ', 'cleared_tanks' => 0];
        }

        return [
            'ok' => true,
            'message' => "ลบถังขึ้นรถ {$cleared} ใบแล้ว",
            'cleared_tanks' => $cleared,
        ];
    }

    /**
     * Soft-delete ถังเตรียมงานทั้งหมดบนรถ (tn_id=-1) — รวมถังค้างจากวันก่อน
     */
    private function clearPrepareTanksOnCar(int $carId): int
    {
        if ($carId < 1 || ! SchemaCache::hasTable('tb_tank_no_scan')) {
            return 0;
        }

        return (int) DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'car')
            ->where('tn_id', -1)
            ->where('group_id', $carId)
            ->update([
                'inactive' => 1,
                'updated_at' => now(),
            ]);
    }
}
