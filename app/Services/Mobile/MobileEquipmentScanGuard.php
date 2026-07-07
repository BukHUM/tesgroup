<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Support\CheckinTimeColumns;
use Illuminate\Support\Facades\DB;

/**
 * Prevents the same equipment QR (scale / printer / inverter) from being active with two teams at once.
 */
class MobileEquipmentScanGuard
{
    /**
     * Morning check-in — block other teams; same driver gets duplicate message.
     */
    public function assertAvailableForCheckIn(
        int $equipmentId,
        string $equipmentLabel,
        int $currentDriverId,
    ): ?string {
        $holder = $this->activeHolderForEquipment($equipmentId);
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
    ): ?string {
        $holder = $this->activeHolderForEquipment($equipmentId);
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
    public function activeHolderForEquipment(int $equipmentId, ?string $date = null): ?array
    {
        if ($equipmentId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return null;
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            return null;
        }

        $today = $date ?? now()->toDateString();

        $base = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'other')
            ->where('user_id', $equipmentId)
            ->whereDate($timeCol, $today);

        if (! SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $latest = (clone $base)->orderByDesc('id')->first(['id', 'update_by']);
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
            ->first(['id', 'update_by']);

        if ($latestIn === null) {
            return null;
        }

        return $this->mapHolder($equipmentId, (int) ($latestIn->update_by ?? 0));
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
