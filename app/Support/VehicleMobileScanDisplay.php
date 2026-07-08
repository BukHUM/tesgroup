<?php

namespace App\Support;

use App\Support\SchemaCache;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Resolve latest mobile scan location for vehicles / equipment master rows.
 */
class VehicleMobileScanDisplay
{
    /** @var array<int, array<string, mixed>|null> */
    private static array $fallbackCache = [];

    /**
     * Preload tb_checkin fallbacks for vehicle rows missing denormalized scan columns.
     *
     * @param  iterable<object>  $rows
     */
    public static function warmFallbackCacheForCars(iterable $rows): void
    {
        $carIds = [];
        foreach ($rows as $row) {
            $id = (int) ($row->id ?? 0);
            if ($id < 1) {
                continue;
            }
            $checkinAt = self::parseTime($row->last_mobile_checkin_at ?? null);
            $checkoutAt = self::parseTime($row->last_mobile_checkout_at ?? null);
            if ($checkinAt === null && $checkoutAt === null) {
                $carIds[] = $id;
            }
        }

        self::loadFallbackCacheForCarIds($carIds);
    }

    /**
     * @param  list<int>  $carIds
     */
    private static function loadFallbackCacheForCarIds(array $carIds): void
    {
        $carIds = array_values(array_unique(array_filter($carIds, fn (int $id) => $id > 0)));
        $missing = array_values(array_filter(
            $carIds,
            fn (int $id) => ! array_key_exists($id, self::$fallbackCache),
        ));
        if ($missing === [] || ! SchemaCache::hasTable('tb_checkin')) {
            return;
        }

        foreach ($missing as $id) {
            self::$fallbackCache[$id] = null;
        }

        $timeCol = SchemaCache::hasColumn('tb_checkin', 'checkin_datetime')
            ? 'checkin_datetime'
            : 'created_at';
        $typeCol = SchemaCache::hasColumn('tb_checkin', 'checkin_type')
            ? 'checkin_type'
            : (SchemaCache::hasColumn('tb_checkin', 'data_type') ? 'data_type' : null);
        if ($typeCol === null) {
            return;
        }

        $locationExpr = SchemaCache::hasColumn('tb_checkin', 'location')
            ? 'c.location'
            : (SchemaCache::hasColumn('tb_checkin', 'chk_address') ? 'c.chk_address as location' : "'' as location");

        $latestSub = DB::table('tb_checkin')
            ->selectRaw('user_id, MAX('.$timeCol.') as max_time')
            ->where('inactive', 0)
            ->whereIn('user_id', $missing)
            ->where($typeCol, 'car')
            ->when(
                SchemaCache::hasColumn('tb_checkin', 'shift_direction'),
                fn ($q) => $q->where('shift_direction', 'in'),
            )
            ->groupBy('user_id');

        $rows = DB::table('tb_checkin as c')
            ->joinSub($latestSub, 'latest', function ($join) use ($timeCol) {
                $join->on('c.user_id', '=', 'latest.user_id')
                    ->on('c.'.$timeCol, '=', 'latest.max_time');
            })
            ->where('c.inactive', 0)
            ->whereIn('c.user_id', $missing)
            ->where('c.'.$typeCol, 'car')
            ->when(
                SchemaCache::hasColumn('tb_checkin', 'shift_direction'),
                fn ($q) => $q->where('c.shift_direction', 'in'),
            )
            ->get([
                'c.user_id',
                'c.'.$timeCol,
                'c.latitude',
                'c.longitude',
                DB::raw($locationExpr),
            ]);

        foreach ($rows as $row) {
            $carId = (int) ($row->user_id ?? 0);
            if ($carId < 1) {
                continue;
            }

            $scannedAt = self::parseTime($row->{$timeCol} ?? null);
            if ($scannedAt === null) {
                continue;
            }

            $lat = self::nullableFloat($row->latitude ?? null);
            $lng = self::nullableFloat($row->longitude ?? null);
            $locationLabel = trim((string) ($row->location ?? ''));
            if ($locationLabel === '' && $lat !== null && $lng !== null) {
                $locationLabel = sprintf('%.5f, %.5f', $lat, $lng);
            }

            self::$fallbackCache[$carId] = [
                'status' => 'checkin',
                'status_label' => self::statusLabel('checkin'),
                'scanned_at' => $scannedAt,
                'location_label' => $locationLabel,
                'latitude' => $lat,
                'longitude' => $lng,
                'maps_url' => ($lat !== null && $lng !== null)
                    ? sprintf('https://www.google.com/maps?q=%s,%s', $lat, $lng)
                    : null,
            ];
        }
    }

    public static function resetFallbackCacheForTesting(): void
    {
        self::$fallbackCache = [];
    }

    /**
     * @return array{
     *   status: string,
     *   status_label: string,
     *   scanned_at: CarbonInterface,
     *   location_label: string,
     *   latitude: float|null,
     *   longitude: float|null,
     *   maps_url: string|null
     * }|null
     */
    public static function resolve(object $row): ?array
    {
        $checkinAt = self::parseTime($row->last_mobile_checkin_at ?? null);
        $checkoutAt = self::parseTime($row->last_mobile_checkout_at ?? null);

        $useCheckout = $checkoutAt !== null
            && ($checkinAt === null || $checkoutAt->greaterThanOrEqualTo($checkinAt));

        $scannedAt = $useCheckout ? $checkoutAt : $checkinAt;
        if ($scannedAt === null) {
            $fallback = self::fallbackFromCheckinLog((int) ($row->id ?? 0));

            return $fallback;
        }

        $status = (string) ($row->last_mobile_scan_status ?? '');
        if ($status === '') {
            $status = $useCheckout ? 'checkout' : 'checkin';
        }

        $lat = self::nullableFloat($row->last_mobile_latitude ?? null);
        $lng = self::nullableFloat($row->last_mobile_longitude ?? null);
        $locationLabel = trim((string) ($row->last_mobile_location ?? ''));
        if ($locationLabel === '' && $lat !== null && $lng !== null) {
            $locationLabel = sprintf('%.5f, %.5f', $lat, $lng);
        }

        return [
            'status' => $status,
            'status_label' => self::statusLabel($status),
            'scanned_at' => $scannedAt,
            'location_label' => $locationLabel,
            'latitude' => $lat,
            'longitude' => $lng,
            'maps_url' => ($lat !== null && $lng !== null)
                ? sprintf('https://www.google.com/maps?q=%s,%s', $lat, $lng)
                : null,
        ];
    }

    /**
     * @return array{
     *   status: string,
     *   status_label: string,
     *   scanned_at: CarbonInterface,
     *   location_label: string,
     *   latitude: float|null,
     *   longitude: float|null,
     *   maps_url: string|null
     * }|null
     */
    private static function fallbackFromCheckinLog(int $carId): ?array
    {
        if ($carId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return null;
        }

        if (array_key_exists($carId, self::$fallbackCache)) {
            return self::$fallbackCache[$carId];
        }

        self::loadFallbackCacheForCarIds([$carId]);

        return self::$fallbackCache[$carId] ?? null;
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'checkout' => 'ปิดงาน (สแกนออก)',
            'checkin' => 'เริ่มงาน (สแกนเข้า)',
            default => 'สแกนล่าสุด',
        };
    }

    private static function parseTime(mixed $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
