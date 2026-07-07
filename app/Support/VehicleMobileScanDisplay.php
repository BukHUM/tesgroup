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

        $timeCol = SchemaCache::hasColumn('tb_checkin', 'checkin_datetime')
            ? 'checkin_datetime'
            : 'created_at';
        $typeCol = SchemaCache::hasColumn('tb_checkin', 'checkin_type')
            ? 'checkin_type'
            : (SchemaCache::hasColumn('tb_checkin', 'data_type') ? 'data_type' : null);
        if ($typeCol === null) {
            return null;
        }

        $row = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('user_id', $carId)
            ->where($typeCol, 'car')
            ->when(
                SchemaCache::hasColumn('tb_checkin', 'shift_direction'),
                fn ($q) => $q->where('shift_direction', 'in'),
            )
            ->orderByDesc($timeCol)
            ->first([
                $timeCol,
                'latitude',
                'longitude',
                DB::raw(SchemaCache::hasColumn('tb_checkin', 'location')
                    ? 'location'
                    : (SchemaCache::hasColumn('tb_checkin', 'chk_address') ? 'chk_address as location' : "'' as location")),
            ]);

        if ($row === null) {
            return null;
        }

        $scannedAt = self::parseTime($row->{$timeCol} ?? null);
        if ($scannedAt === null) {
            return null;
        }

        $lat = self::nullableFloat($row->latitude ?? null);
        $lng = self::nullableFloat($row->longitude ?? null);
        $locationLabel = trim((string) ($row->location ?? ''));
        if ($locationLabel === '' && $lat !== null && $lng !== null) {
            $locationLabel = sprintf('%.5f, %.5f', $lat, $lng);
        }

        return [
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
