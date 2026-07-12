<?php

namespace App\Services\Mobile;

use App\Support\CheckinTimeColumns;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * ลบรายการสแกนหน้าเช็คอินเตรียมงาน — ได้เฉพาะก่อนเริ่มเดินทาง/เก็บขน
 */
class MobilePrepareScanRemoveService
{
    public const KIND_CHECKIN = 'checkin';

    public const KIND_TANK = 'tank';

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
            default => ['ok' => false, 'message' => 'ชนิดรายการไม่ถูกต้อง'],
        };
    }

    /**
     * มีรายการที่เริ่มเดินทางหรือเช็คอินหน้างานแล้วหรือไม่
     */
    public function driverHasStartedCollection(int $driverId): bool
    {
        if ($driverId < 1 || ! SchemaCache::hasTable('tb_transaction')) {
            return false;
        }

        $query = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->where('driver_id', $driverId)
            ->whereNull('completed_at');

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

        return $query->exists();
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
        if (! in_array($dataType, ['emp', 'car', 'other'], true) || $entityId < 1) {
            return ['ok' => false, 'message' => 'ข้อมูลรายการไม่ครบ'];
        }

        if ($dataType === 'car') {
            $carId = $entityId;
            $prepareTanks = $this->countPrepareTanksOnCar($carId);
            if ($prepareTanks > 0) {
                return [
                    'ok' => false,
                    'message' => "มีถังขึ้นรถแล้ว {$prepareTanks} ใบ — ลบถังออกก่อน แล้วค่อยลบรถ",
                ];
            }
        }

        $timeCol = CheckinTimeColumns::primary();
        $query = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('update_by', $driverId)
            ->where('user_id', $entityId)
            ->where('checkin_type', $dataType);

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $query->where('shift_direction', 'in');
        }

        if (SchemaCache::hasColumn('tb_checkin', $timeCol)) {
            $query->whereDate($timeCol, now()->toDateString());
        }

        $ids = $query->orderByDesc('id')->limit(20)->pluck('id')->all();
        if ($ids === []) {
            return ['ok' => false, 'message' => 'ไม่พบรายการสแกนที่ลบได้'];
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

        return ['ok' => true, 'message' => "ลบ{$label}ออกจากรายการสแกนแล้ว"];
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

    private function countPrepareTanksOnCar(int $carId): int
    {
        if ($carId < 1 || ! SchemaCache::hasTable('tb_tank_no_scan')) {
            return 0;
        }

        return (int) DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'car')
            ->where('tn_id', -1)
            ->where('group_id', $carId)
            ->count();
    }
}
