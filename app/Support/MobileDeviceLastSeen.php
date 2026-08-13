<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Last-seen phone identity per employee — survives Sanctum token rotation on login.
 */
final class MobileDeviceLastSeen
{
    public const TABLE = 'tb_user_mobile_device_last';

    /**
     * @param  array{device_id?: ?string, device_brand?: ?string, device_model?: ?string, device_platform?: ?string, os_version?: ?string, os_sdk?: ?int, app_version?: ?string}  $meta
     */
    public static function remember(int $userId, array $meta): void
    {
        if ($userId < 1 || ! SchemaCache::hasTable(self::TABLE)) {
            return;
        }

        $incoming = self::normalizeMeta($meta);
        if (self::isEmpty($incoming)) {
            return;
        }

        $existing = DB::table(self::TABLE)->where('user_id', $userId)->first();
        $merged = $existing === null
            ? $incoming
            : self::merge(self::fromRow($existing), $incoming);

        $now = now();
        $payload = [
            'device_id' => $merged['device_id'],
            'brand' => $merged['device_brand'],
            'model' => $merged['device_model'],
            'platform' => $merged['device_platform'],
            'os_version' => $merged['os_version'],
            'os_sdk' => $merged['os_sdk'],
            'app_version' => $merged['app_version'],
            'seen_at' => $now,
            'updated_at' => $now,
        ];

        if ($existing === null) {
            DB::table(self::TABLE)->insert(array_merge($payload, [
                'user_id' => $userId,
                'created_at' => $now,
            ]));

            return;
        }

        DB::table(self::TABLE)->where('user_id', $userId)->update($payload);
    }

    /**
     * @return array<int, array{device_id: ?string, device_brand: ?string, device_model: ?string, device_platform: ?string, os_version: ?string, os_sdk: ?int, app_version: ?string, seen_at: mixed}>
     */
    public static function allByUserId(): array
    {
        if (! SchemaCache::hasTable(self::TABLE)) {
            return [];
        }

        return self::mapRows(DB::table(self::TABLE)->get());
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, array{device_id: ?string, device_brand: ?string, device_model: ?string, device_platform: ?string, os_version: ?string, os_sdk: ?int, app_version: ?string, seen_at: mixed}>
     */
    public static function forUserIds(array $userIds): array
    {
        if ($userIds === [] || ! SchemaCache::hasTable(self::TABLE)) {
            return [];
        }

        return self::mapRows(DB::table(self::TABLE)->whereIn('user_id', $userIds)->get());
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>|iterable<int, object>  $rows
     * @return array<int, array{device_id: ?string, device_brand: ?string, device_model: ?string, device_platform: ?string, os_version: ?string, os_sdk: ?int, app_version: ?string, seen_at: mixed}>
     */
    private static function mapRows(iterable $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->user_id] = self::fromRow($row);
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overlay
     * @return array{device_id: ?string, device_brand: ?string, device_model: ?string, device_platform: ?string, os_version: ?string, os_sdk: ?int, app_version: ?string}
     */
    public static function merge(array $base, array $overlay): array
    {
        $base = self::normalizeMeta($base);
        $overlay = self::normalizeMeta($overlay);

        foreach (['device_id', 'device_brand', 'device_model', 'device_platform', 'os_version', 'os_sdk', 'app_version'] as $key) {
            if ($overlay[$key] !== null && $overlay[$key] !== '') {
                if ($key === 'app_version' && self::appVersionHasBuild((string) $base[$key]) && ! self::appVersionHasBuild((string) $overlay[$key])) {
                    continue;
                }
                $base[$key] = $overlay[$key];
            }
        }

        if ($base['device_brand'] === null) {
            $base['device_brand'] = DeviceBrand::inferFromText(
                trim((string) ($base['device_model'] ?? '').' '.(string) ($overlay['device_model'] ?? ''))
            );
        }

        return $base;
    }

    /**
     * @return array{device_id: ?string, device_brand: ?string, device_model: ?string, device_platform: ?string, os_version: ?string, os_sdk: ?int, app_version: ?string}
     */
    public static function normalizeMeta(array $meta): array
    {
        $deviceId = MobileDeviceId::normalize($meta['device_id'] ?? $meta['imei'] ?? null);
        $brand = DeviceBrand::fromLoginInput($meta);
        $model = MobileTokenDeviceMeta::normalizeModel($meta['device_model'] ?? $meta['model'] ?? null);

        return [
            'device_id' => $deviceId,
            'device_brand' => $brand,
            'device_model' => $model,
            'device_platform' => MobileTokenDeviceMeta::normalizePlatform(
                $meta['device_platform'] ?? $meta['platform'] ?? null
            ),
            'os_version' => MobileTokenDeviceMeta::normalizeOsVersion($meta['os_version'] ?? null),
            'os_sdk' => MobileTokenDeviceMeta::normalizeSdk($meta['os_sdk'] ?? null),
            'app_version' => MobileTokenDeviceMeta::normalizeAppVersion(
                $meta['app_version'] ?? null,
                $meta['app_build'] ?? $meta['build_number'] ?? null
            ),
        ];
    }

    /**
     * @return array{device_id: ?string, device_brand: ?string, device_model: ?string, device_platform: ?string, os_version: ?string, os_sdk: ?int, app_version: ?string, seen_at: mixed}
     */
    private static function fromRow(object $row): array
    {
        return [
            'device_id' => $row->device_id !== null && $row->device_id !== '' ? (string) $row->device_id : null,
            'device_brand' => $row->brand !== null && $row->brand !== '' ? (string) $row->brand : null,
            'device_model' => $row->model !== null && $row->model !== '' ? (string) $row->model : null,
            'device_platform' => $row->platform !== null && $row->platform !== '' ? (string) $row->platform : null,
            'os_version' => $row->os_version !== null && $row->os_version !== '' ? (string) $row->os_version : null,
            'os_sdk' => $row->os_sdk !== null ? (int) $row->os_sdk : null,
            'app_version' => $row->app_version !== null && $row->app_version !== '' ? (string) $row->app_version : null,
            'seen_at' => $row->seen_at ?? null,
        ];
    }

    /**
     * @param  array{device_id: ?string, device_brand: ?string, device_model: ?string, device_platform: ?string, os_version: ?string, os_sdk: ?int, app_version: ?string}  $meta
     */
    private static function appVersionHasBuild(string $value): bool
    {
        return (bool) preg_match('/\(\d+\)\s*$/', trim($value));
    }

    private static function isEmpty(array $meta): bool
    {
        foreach ($meta as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }
}
