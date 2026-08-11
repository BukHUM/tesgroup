<?php

namespace App\Services\Vehicle;

use App\Models\Transaction;
use App\Models\User;
use App\Support\CheckinTimeColumns;
use App\Support\SchemaCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * สถานะการผูกใช้งานรถวันนี้ — อธิบายว่าทำไมรถบางคันเลือกในฟอร์มรายการเก็บขนไม่ได้
 * (ถูกคนขับอื่นใช้ในรายการวันนี้ / หรือสแกนเข้าบนมือถือแล้วยังไม่สแกนออก)
 */
class VehicleCurrentUsageService
{
    /**
     * @param  list<int>|Collection<int, int>  $carIds
     * @return Collection<int, array{
     *   status: 'free'|'in_use',
     *   transaction_count: int,
     *   drivers: list<array{id: int, name: string}>,
     *   routes: list<string>,
     *   hospitals: list<string>,
     *   refs: list<string>,
     *   checked_in: bool,
     *   checked_in_by: ?string
     * }>
     */
    public function forCarIds(iterable $carIds, ?string $docDate = null): Collection
    {
        $ids = collect($carIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $empty = [
            'status' => 'free',
            'transaction_count' => 0,
            'drivers' => [],
            'routes' => [],
            'hospitals' => [],
            'refs' => [],
            'checked_in' => false,
            'checked_in_by' => null,
        ];

        if ($ids->isEmpty()) {
            return collect();
        }

        $date = $docDate ?: now()->toDateString();
        $result = $ids->mapWithKeys(fn (int $id) => [$id => $empty])->all();

        $transactions = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $date)
            ->whereIn('car_id', $ids->all())
            ->where('car_id', '>', 0)
            ->with([
                'driver:id,full_name,uname',
                'routeParentZone:id,parent_zone_name,parent_zone_code',
                'hospital:id,hospital_name',
            ])
            ->orderBy('id')
            ->get([
                'id',
                'car_id',
                'driver_id',
                'hospital_id',
                'route_parent_zone_id',
                'ref_no',
            ]);

        foreach ($transactions as $tx) {
            $carId = (int) $tx->car_id;
            if (! isset($result[$carId])) {
                continue;
            }

            $row = &$result[$carId];
            $row['status'] = 'in_use';
            $row['transaction_count']++;

            $driver = $tx->driver;
            if ($driver) {
                $driverId = (int) $driver->id;
                $driverName = trim((string) ($driver->full_name ?: $driver->uname ?: 'User #'.$driverId));
                if (! collect($row['drivers'])->contains(fn ($d) => (int) $d['id'] === $driverId)) {
                    $row['drivers'][] = ['id' => $driverId, 'name' => $driverName];
                }
            }

            $zone = $tx->routeParentZone;
            if ($zone) {
                $label = trim((string) $zone->parent_zone_name);
                $code = trim((string) ($zone->parent_zone_code ?? ''));
                if ($code !== '') {
                    $label = $label === '' ? $code : "{$label} ({$code})";
                }
                if ($label !== '' && ! in_array($label, $row['routes'], true)) {
                    $row['routes'][] = $label;
                }
            }

            $hospitalName = trim((string) ($tx->hospital?->hospital_name ?? ''));
            if ($hospitalName !== '' && ! in_array($hospitalName, $row['hospitals'], true)) {
                $row['hospitals'][] = $hospitalName;
            }

            $ref = trim((string) ($tx->ref_no ?? ''));
            if ($ref === '') {
                $ref = 'TN-'.$tx->id;
            }
            if (! in_array($ref, $row['refs'], true)) {
                $row['refs'][] = $ref;
            }

            unset($row);
        }

        foreach ($this->pendingCarCheckinsByCarId($ids->all(), $date) as $carId => $driverName) {
            if (! isset($result[$carId])) {
                continue;
            }
            $result[$carId]['checked_in'] = true;
            $result[$carId]['checked_in_by'] = $driverName;
            if ($result[$carId]['status'] === 'free') {
                $result[$carId]['status'] = 'in_use';
            }
        }

        return collect($result);
    }

    /**
     * @param  list<int>  $carIds
     * @return array<int, string> car_id => driver display name
     */
    private function pendingCarCheckinsByCarId(array $carIds, string $date): array
    {
        if ($carIds === [] || ! SchemaCache::hasTable('tb_checkin')) {
            return [];
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $hasShift = SchemaCache::hasColumn('tb_checkin', 'shift_direction');
        $hasDataType = SchemaCache::hasColumn('tb_checkin', 'data_type');
        $hasUpdateBy = SchemaCache::hasColumn('tb_checkin', 'update_by');

        $inQuery = DB::table('tb_checkin as c')
            ->where('c.inactive', 0)
            ->whereDate("c.{$timeCol}", $date)
            ->whereIn('c.user_id', $carIds);

        if ($hasShift) {
            $inQuery->where('c.shift_direction', 'in');
        }

        if ($hasDataType) {
            $inQuery->where(function ($q) {
                $q->where('c.checkin_type', 'car')
                    ->orWhere('c.data_type', 'car');
            });
        } else {
            $inQuery->where('c.checkin_type', 'car');
        }

        $inRows = $inQuery
            ->orderByDesc('c.id')
            ->get(array_values(array_filter([
                'c.id',
                'c.user_id',
                $hasUpdateBy ? 'c.update_by' : null,
            ])));

        if ($inRows->isEmpty()) {
            return [];
        }

        $outKeys = [];
        if ($hasShift) {
            $outQuery = DB::table('tb_checkin as c')
                ->where('c.inactive', 0)
                ->whereDate("c.{$timeCol}", $date)
                ->where('c.shift_direction', 'out')
                ->whereIn('c.user_id', $carIds);

            if ($hasDataType) {
                $outQuery->where(function ($q) {
                    $q->where('c.checkin_type', 'car')
                        ->orWhere('c.data_type', 'car');
                });
            } else {
                $outQuery->where('c.checkin_type', 'car');
            }

            foreach ($outQuery->get(['c.user_id']) as $out) {
                $outKeys[(int) $out->user_id] = true;
            }
        }

        $pending = [];
        $driverIds = [];
        foreach ($inRows as $row) {
            $carId = (int) $row->user_id;
            if ($carId < 1 || isset($pending[$carId]) || isset($outKeys[$carId])) {
                continue;
            }
            $driverId = $hasUpdateBy ? (int) ($row->update_by ?? 0) : 0;
            $pending[$carId] = $driverId;
            if ($driverId > 0) {
                $driverIds[] = $driverId;
            }
        }

        if ($pending === []) {
            return [];
        }

        $drivers = $driverIds === []
            ? collect()
            : User::query()
                ->whereIn('id', array_values(array_unique($driverIds)))
                ->get(['id', 'full_name', 'uname'])
                ->keyBy('id');

        $labeled = [];
        foreach ($pending as $carId => $driverId) {
            $driver = $drivers->get($driverId);
            $name = $driver
                ? trim((string) ($driver->full_name ?: $driver->uname ?: 'User #'.$driverId))
                : null;
            $labeled[$carId] = $name !== null && $name !== '' ? $name : 'ทีมสนาม';
        }

        return $labeled;
    }
}
