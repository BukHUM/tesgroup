<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Prev-day recirculation lock for morning tank-on-truck scans, with first-day cold start.
 */
class MobileTankCarLoadHistoryGuard
{
    /**
     * Car has never loaded tanks on a calendar day before today → first workday bootstrap.
     */
    public function isCarInColdStart(int $carId, ?Carbon $now = null): bool
    {
        if ($carId <= 0 || ! SchemaCache::hasTable('tb_tank_no_scan')) {
            return true;
        }

        $today = ($now ?? now())->timezone(config('app.timezone'))->toDateString();

        return ! DB::table('tb_tank_no_scan')
            ->where('dt_group', 'car')
            ->where('group_id', $carId)
            ->whereDate('created_at', '<', $today)
            ->exists();
    }

    /**
     * Tank must have been scanned onto this car on the previous calendar day.
     *
     * @return string|null Thai error when blocked; null when allowed.
     */
    public function assertEligibleFromPreviousWorkday(
        int $qrId,
        string $qr,
        int $carId,
        ?Carbon $now = null,
    ): ?string {
        if ($carId <= 0) {
            return 'ไม่พบรหัสรถ — ไม่สามารถตรวจประวัติถังขึ้นรถได้';
        }

        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return null;
        }

        if ($this->tankUsedOnCarOnDate($qrId, $qr, $carId, $this->previousWorkday($now))) {
            return null;
        }

        return 'ถังนี้ไม่ได้อยู่ในชุดที่ทีมรถนี้ใช้งานเมื่อวาน — สแกนขึ้นรถไม่ได้';
    }

    /**
     * Active hospital placement that may be picked up onto the truck (overnight at รพ.).
     */
    public function findActiveOvernightHospitalScan(int $qrId, string $qr): ?object
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return null;
        }

        $q = DB::table('tb_tank_no_scan as s')
            ->where('s.inactive', 0)
            ->where('s.dt_group', 'hos')
            ->orderByDesc('s.id')
            ->select(['s.id', 's.qr_id', 's.qr', 's.group_id', 's.created_at']);

        $this->applyTankIdentityFilter($q, 's', $qrId, $qr);

        return $q->first();
    }

    /**
     * Close active hos rows so the tank can leave the hospital onto the truck.
     */
    public function closeActiveHospitalPlacements(int $qrId, string $qr, ?Carbon $now = null): int
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return 0;
        }

        $at = $now ?? now();
        $q = DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'hos');

        $this->applyTankIdentityFilter($q, 'tb_tank_no_scan', $qrId, $qr);

        return (int) $q->update([
            'inactive' => 1,
            'updated_at' => $at,
        ]);
    }

    public function previousWorkday(?Carbon $now = null): string
    {
        return ($now ?? now())
            ->timezone(config('app.timezone'))
            ->subDay()
            ->toDateString();
    }

    private function tankUsedOnCarOnDate(int $qrId, string $qr, int $carId, string $date): bool
    {
        $q = DB::table('tb_tank_no_scan as s')
            ->where('s.dt_group', 'car')
            ->where('s.group_id', $carId)
            ->whereDate('s.created_at', $date);

        $this->applyTankIdentityFilter($q, 's', $qrId, $qr);

        return $q->exists();
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private function applyTankIdentityFilter($query, string $alias, int $qrId, string $qr): void
    {
        $query->where(function ($w) use ($alias, $qrId, $qr): void {
            if ($qrId > 0) {
                $w->where("{$alias}.qr_id", $qrId);
                if ($qr !== '') {
                    $w->orWhere("{$alias}.qr", $qr);
                }

                return;
            }

            if ($qr !== '') {
                $w->where("{$alias}.qr", $qr);
            }
        });
    }
}
