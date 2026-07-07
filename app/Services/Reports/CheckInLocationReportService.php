<?php

namespace App\Services\Reports;

use App\Support\SchemaCache;

use App\Services\Mobile\MobileRemoteConfigService;
use App\Support\GeoDistance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CheckInLocationReportService
{
    public function __construct(
        private readonly MobileRemoteConfigService $mobileConfig,
    ) {}

    /**
     * @return Collection<int, object>
     */
    public function rows(Request $request): Collection
    {
        if (! SchemaCache::hasTable('tb_checkin')) {
            return collect();
        }

        $dateFrom = Carbon::parse($request->input('date_from', now()->toDateString()))->startOfDay();
        $dateTo = Carbon::parse($request->input('date_to', now()->toDateString()))->endOfDay();
        $factoryId = (int) $request->input('factory_id', 0);
        $routeId = (int) $request->input('route_id', 0);
        $checkinType = trim((string) $request->input('checkin_type', ''));

        $timeCol = SchemaCache::hasColumn('tb_checkin', 'checkin_datetime') ? 'checkin_datetime' : 'checkin_time';
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $query = DB::table('tb_checkin as c')
            ->where('c.inactive', 0)
            ->whereBetween("c.{$timeCol}", [$dateFrom, $dateTo])
            ->when($factoryId > 0 && SchemaCache::hasColumn('tb_checkin', 'factory_id'), fn ($q) => $q->where('c.factory_id', $factoryId))
            ->when($checkinType !== '', fn ($q) => $q->where('c.checkin_type', $checkinType))
            ->when(SchemaCache::hasColumn('tb_checkin', 'shift_direction'), fn ($q) => $q->where('c.shift_direction', 'in'));

        if ($routeId > 0 && SchemaCache::hasTable('tb_user_parent_zone')) {
            $query->whereExists(function ($sub) use ($routeId) {
                $sub->select(DB::raw(1))
                    ->from('tb_user_parent_zone as upz')
                    ->whereColumn('upz.user_id', 'c.user_id')
                    ->where('upz.parent_zone_id', $routeId);
            });
        }

        if (SchemaCache::hasColumn('tb_checkin', 'factory_id')) {
            $query->leftJoin('tb_factory as f', 'f.id', '=', 'c.factory_id');
        } else {
            $query->leftJoin('tb_factory as f', DB::raw('1'), DB::raw('0'));
        }

        $query->leftJoin('tb_user as scanned', function ($join) {
            $join->on('scanned.id', '=', 'c.user_id')
                ->where('c.checkin_type', 'emp');
        });
        $query->leftJoin('tb_car as car', function ($join) {
            $join->on('car.id', '=', 'c.user_id')
                ->where('c.checkin_type', 'car');
        });
        $query->leftJoin('tb_user as driver', 'driver.id', '=', 'c.update_by');

        $nameExpr = "CASE
            WHEN c.checkin_type = 'emp' THEN COALESCE(scanned.full_name, scanned.uname, '')
            WHEN c.checkin_type = 'car' THEN COALESCE(car.car_no, '')
            ELSE COALESCE(NULLIF(c.note, ''), CONCAT('อุปกรณ์ #', c.user_id))
        END";

        $rows = $query
            ->select([
                'c.id',
                DB::raw("c.`{$timeCol}` as checkin_at"),
                'c.checkin_type',
                'c.user_id',
                'c.factory_id',
                'c.latitude',
                'c.longitude',
                DB::raw('COALESCE(NULLIF(c.chk_address, \'\'), c.location) as location_text'),
                DB::raw($nameExpr.' as entity_name'),
                DB::raw('COALESCE(f.full_name, f.shot_name, \'\') as factory_name'),
                'f.latitude as factory_latitude',
                'f.longitude as factory_longitude',
                DB::raw('COALESCE(driver.full_name, driver.uname, \'\') as recorded_by_name'),
            ])
            ->orderByDesc("c.{$timeCol}")
            ->orderByDesc('c.id')
            ->limit(2000)
            ->get();

        $maxKm = $this->mobileConfig->factoryCheckinRadiusKm();

        return $rows->map(function ($row) use ($maxKm) {
            $lat = GeoDistance::parseCoordinate($row->latitude ?? null);
            $lng = GeoDistance::parseCoordinate($row->longitude ?? null);
            $facLat = GeoDistance::parseCoordinate($row->factory_latitude ?? null);
            $facLng = GeoDistance::parseCoordinate($row->factory_longitude ?? null);

            $distanceKm = null;
            $outside = false;
            if ($lat !== null && $lng !== null && $facLat !== null && $facLng !== null) {
                $distanceKm = GeoDistance::haversineKm($lat, $lng, $facLat, $facLng);
                $outside = $distanceKm > $maxKm;
            }

            $row->distance_km = $distanceKm;
            $row->outside_factory = $outside;
            $row->maps_url = ($lat !== null && $lng !== null)
                ? 'https://www.google.com/maps?q='.rawurlencode($lat.','.$lng)
                : null;
            $row->factory_maps_url = ($facLat !== null && $facLng !== null)
                ? 'https://www.google.com/maps?q='.rawurlencode($facLat.','.$facLng)
                : null;
            $row->max_radius_km = $maxKm;

            return $row;
        });
    }

    /**
     * @return array{total: int, outside: int, with_gps: int}
     */
    public function summarize(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'outside' => $rows->where('outside_factory', true)->count(),
            'with_gps' => $rows->filter(fn ($r) => $r->latitude !== null && $r->longitude !== null)->count(),
        ];
    }
}
