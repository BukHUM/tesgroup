<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Normalize and persist mobile device / OS metadata on Sanctum personal access tokens.
 */
class MobileTokenDeviceMeta
{
    /** @var list<string> */
    public const COLUMNS = [
        'device_platform',
        'os_version',
        'os_sdk',
        'device_model',
        'device_brand',
        'device_id',
        'app_version',
    ];

    /**
     * @param  array<string, mixed>  $input
     * @return array{device_platform: ?string, os_version: ?string, os_sdk: ?int, device_model: ?string, device_brand: ?string, device_id: ?string, app_version: ?string}
     */
    public static function fromLoginInput(array $input): array
    {
        $platform = self::normalizePlatform($input['device_platform'] ?? $input['platform'] ?? null);
        $osVersion = self::normalizeOsVersion(
            $input['os_version'] ?? $input['android_version'] ?? $input['device_os_version'] ?? null
        );
        $osSdk = self::normalizeSdk($input['os_sdk'] ?? $input['sdk_int'] ?? null);
        $model = self::normalizeModel($input['device_model'] ?? $input['model'] ?? null);
        $brand = DeviceBrand::fromLoginInput($input + ['device_model' => $model]);
        $deviceId = MobileDeviceId::normalize($input['device_id'] ?? $input['imei'] ?? null);
        $appVersion = self::normalizeAppVersion(
            $input['app_version'] ?? null,
            $input['app_build'] ?? $input['build_number'] ?? null
        );

        return [
            'device_platform' => $platform,
            'os_version' => $osVersion,
            'os_sdk' => $osSdk,
            'device_model' => $model,
            'device_brand' => $brand,
            'device_id' => $deviceId,
            'app_version' => $appVersion,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $device  client.device from mobile logs
     * @return array{device_platform: ?string, os_version: ?string, os_sdk: ?int, device_model: ?string, device_brand: ?string, device_id: ?string, app_version: ?string}
     */
    public static function fromClientPayload(?array $device, mixed $appVersion = null, mixed $appBuild = null): array
    {
        $device = is_array($device) ? $device : [];

        return self::fromLoginInput([
            'device_platform' => $device['platform'] ?? null,
            'os_version' => $device['release'] ?? $device['system_version'] ?? $device['os_version'] ?? null,
            'os_sdk' => $device['sdk_int'] ?? $device['os_sdk'] ?? null,
            'device_model' => $device['model'] ?? null,
            'device_brand' => $device['brand'] ?? $device['manufacturer'] ?? null,
            'device_id' => $device['device_id'] ?? $device['android_id'] ?? $device['id'] ?? null,
            'app_version' => $appVersion,
            'app_build' => $appBuild,
        ]);
    }

    public static function displayLabel(?string $platform, ?string $osVersion, ?int $osSdk): string
    {
        $platform = self::normalizePlatform($platform);
        $osVersion = self::normalizeOsVersion($osVersion);
        $osSdk = self::normalizeSdk($osSdk);

        if ($platform === 'android') {
            if ($osVersion !== null) {
                return $osSdk !== null ? "Android {$osVersion} (API {$osSdk})" : "Android {$osVersion}";
            }
            if ($osSdk !== null) {
                return "Android API {$osSdk}";
            }

            return 'Android';
        }

        if ($platform === 'ios') {
            if ($osVersion !== null) {
                return "iOS {$osVersion}";
            }

            return 'iOS';
        }

        if ($osVersion !== null) {
            return $osSdk !== null ? "{$osVersion} (API {$osSdk})" : $osVersion;
        }

        return '—';
    }

    /**
     * @param  array{device_platform?: ?string, os_version?: ?string, os_sdk?: ?int, device_model?: ?string, device_brand?: ?string, device_id?: ?string, app_version?: ?string}  $meta
     */
    public static function applyToToken(mixed $tokenRecord, array $meta): void
    {
        if ($tokenRecord === null) {
            return;
        }

        $payload = [];
        foreach (self::COLUMNS as $column) {
            if (! SchemaCache::hasColumn('personal_access_tokens', $column)) {
                continue;
            }
            if (! array_key_exists($column, $meta) || $meta[$column] === null || $meta[$column] === '') {
                continue;
            }
            $payload[$column] = $meta[$column];
        }

        if ($payload === []) {
            return;
        }

        $tokenRecord->forceFill($payload)->save();
    }

    public static function normalizePlatform(mixed $value): ?string
    {
        $value = strtolower(trim((string) $value));
        if ($value === 'android' || $value === 'ios') {
            return $value;
        }

        return null;
    }

    public static function normalizeOsVersion(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || strcasecmp($value, 'null') === 0 || strcasecmp($value, 'unknown') === 0) {
            return null;
        }

        return Str::limit($value, 32, '');
    }

    public static function normalizeSdk(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_numeric($value)) {
            return null;
        }
        $sdk = (int) $value;
        if ($sdk < 1 || $sdk > 99) {
            return null;
        }

        return $sdk;
    }

    public static function normalizeModel(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return Str::limit($value, 96, '');
    }

    /**
     * Play Console / pubspec `version: name+build` → `name (build)`.
     *
     * @var array<string, string>
     */
    private const KNOWN_BUILDS = [
        '1.0.0' => '1',
        '1.0.1' => '2',
        '1.0.2' => '3',
    ];

    public static function normalizeAppVersion(mixed $value, mixed $build = null): ?string
    {
        $value = trim((string) $value);
        $build = trim((string) $build);
        if ($value === '') {
            return ($build !== '' && $build !== '0') ? Str::limit($build, 64, '') : null;
        }
        if (preg_match('/\(\d+\)\s*$/', $value)) {
            return Str::limit($value, 64, '');
        }
        if ($build === '' || $build === '0') {
            $build = self::KNOWN_BUILDS[$value] ?? '';
        }
        if ($build !== '' && $build !== '0') {
            $value .= ' ('.$build.')';
        }

        return Str::limit($value, 64, '');
    }
}
