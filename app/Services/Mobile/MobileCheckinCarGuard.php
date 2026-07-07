<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * บังคับสแกนรถเข้างาน: ต้องตรงกับรถในรายการเก็บขนวันนี้ (ถ้ามีกำหนดไว้)
 */
class MobileCheckinCarGuard
{
    /**
     * รถที่ผูกในรายการขนส่งวันนี้ของคนขับ
     *
     * @return list<int>
     */
    public function assignedCarIdsForDriver(int $driverUserId, ?string $date = null): array
    {
        if ($driverUserId < 1 || ! SchemaCache::hasTable('tb_transaction')) {
            return [];
        }

        if (! SchemaCache::hasColumn('tb_transaction', 'car_id')) {
            return [];
        }

        $date = $date ?? now()->toDateString();

        return Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $date)
            ->where('driver_id', $driverUserId)
            ->whereNotNull('car_id')
            ->where('car_id', '>', 0)
            ->pluck('car_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    public function validateScan(
        ?User $gateUser,
        int $driverUserId,
        int $scannedCarId,
        string $checkinMode = 'car',
    ): ?string {
        if ($checkinMode !== 'car' || $scannedCarId < 1) {
            return null;
        }

        if ($gateUser !== null && $gateUser->bypassesMobileEmployeeScope()) {
            return null;
        }

        $assigned = $this->assignedCarIdsForDriver($driverUserId);
        if ($assigned === []) {
            return null;
        }

        if (in_array($scannedCarId, $assigned, true)) {
            return null;
        }

        return $this->wrongCarForPlanMessage($assigned, $scannedCarId);
    }

    /**
     * @param  list<int>  $assignedCarIds
     */
    public function wrongCarForPlanMessage(array $assignedCarIds, int $scannedCarId): string
    {
        $expected = $this->carLabels($assignedCarIds);
        $expectedText = $expected !== []
            ? implode(', ', $expected)
            : implode(', ', $assignedCarIds);

        $scanned = $this->carLabel($scannedCarId);
        if ($scanned !== '') {
            return "รถทะเบียน {$scanned} ไม่ตรงกับรายการเก็บขนวันนี้ — ใช้รถ {$expectedText} ตามที่กำหนดในแผน";
        }

        return "รถคันนี้ไม่ตรงกับรายการเก็บขนวันนี้ — ใช้รถ {$expectedText} ตามที่กำหนดในแผน";
    }

    /**
     * @param  list<int>  $carIds
     * @return list<string>
     */
    private function carLabels(array $carIds): array
    {
        if ($carIds === [] || ! SchemaCache::hasTable('tb_car')) {
            return [];
        }

        return DB::table('tb_car')
            ->whereIn('id', $carIds)
            ->where('inactive', 0)
            ->orderBy('id')
            ->pluck('car_no')
            ->map(fn ($no) => trim((string) $no))
            ->filter(fn (string $no) => $no !== '')
            ->values()
            ->all();
    }

    private function carLabel(int $carId): string
    {
        if ($carId < 1 || ! SchemaCache::hasTable('tb_car')) {
            return '';
        }

        $no = DB::table('tb_car')
            ->where('id', $carId)
            ->where('inactive', 0)
            ->value('car_no');

        return trim((string) ($no ?? ''));
    }
}
