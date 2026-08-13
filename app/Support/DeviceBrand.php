<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Normalize / infer phone brand from login metadata or model code.
 */
final class DeviceBrand
{
    /** @var array<string, string> */
    private const KNOWN = [
        'samsung' => 'Samsung',
        'google' => 'Google',
        'oppo' => 'OPPO',
        'xiaomi' => 'Xiaomi',
        'redmi' => 'Xiaomi',
        'poco' => 'Xiaomi',
        'vivo' => 'vivo',
        'realme' => 'realme',
        'huawei' => 'Huawei',
        'honor' => 'Honor',
        'oneplus' => 'OnePlus',
        'motorola' => 'Motorola',
        'moto' => 'Motorola',
        'asus' => 'ASUS',
        'sony' => 'Sony',
        'nokia' => 'Nokia',
        'lenovo' => 'Lenovo',
        'infinix' => 'Infinix',
        'tecno' => 'TECNO',
        'itel' => 'itel',
        'apple' => 'Apple',
        'lge' => 'LG',
        'lg' => 'LG',
        'htc' => 'HTC',
        'nothing' => 'Nothing',
        'fairphone' => 'Fairphone',
        'sharp' => 'Sharp',
        'tcl' => 'TCL',
        'zte' => 'ZTE',
        'meizu' => 'Meizu',
    ];

    public static function fromLoginInput(array $input): ?string
    {
        $brand = self::normalize(
            $input['device_brand'] ?? $input['brand'] ?? $input['manufacturer'] ?? null
        );
        if ($brand !== null) {
            return $brand;
        }

        return self::inferFromModel($input['device_model'] ?? $input['model'] ?? null);
    }

    public static function normalize(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || strcasecmp($value, 'unknown') === 0 || strcasecmp($value, 'null') === 0) {
            return null;
        }

        $lower = strtolower($value);
        if (isset(self::KNOWN[$lower])) {
            return self::KNOWN[$lower];
        }

        return Str::limit(Str::title($value), 48, '');
    }

    public static function inferFromModel(mixed $model): ?string
    {
        $model = trim((string) $model);
        if ($model === '') {
            return null;
        }

        $upper = strtoupper($model);
        $lower = strtolower($model);

        if (str_starts_with($upper, 'SM-') || str_contains($lower, 'galaxy')) {
            return 'Samsung';
        }
        if (str_contains($lower, 'pixel')) {
            return 'Google';
        }
        if (str_starts_with($upper, 'CPH') || str_starts_with($upper, 'PCHM') || str_starts_with($upper, 'PCPM')) {
            return 'OPPO';
        }
        if (str_starts_with($upper, 'RMX') || str_contains($lower, 'realme')) {
            return 'realme';
        }
        if (str_starts_with($upper, 'V') && preg_match('/^V[0-9]{4}/', $upper) === 1) {
            return 'vivo';
        }
        if (str_contains($lower, 'redmi') || str_contains($lower, 'poco') || str_contains($lower, 'xiaomi')) {
            return 'Xiaomi';
        }
        if (preg_match('/^2[0-9]{4}[A-Z0-9]{2,}$/', $upper) === 1) {
            return 'Xiaomi';
        }
        if (str_contains($lower, 'iphone') || str_contains($lower, 'ipad') || str_starts_with($upper, 'IPHONE')) {
            return 'Apple';
        }
        if (str_contains($lower, 'huawei') || str_starts_with($upper, 'ELS') || str_starts_with($upper, 'ANA-')) {
            return 'Huawei';
        }
        if (str_contains($lower, 'motorola') || str_starts_with($lower, 'moto ')) {
            return 'Motorola';
        }
        if (str_contains($lower, 'asus') || str_contains($lower, 'zenfone') || str_contains($lower, 'rog')) {
            return 'ASUS';
        }

        return null;
    }

    public static function inferFromText(mixed $text): ?string
    {
        $fromModel = self::inferFromModel($text);
        if ($fromModel !== null) {
            return $fromModel;
        }

        $lower = strtolower(trim((string) $text));
        if ($lower === '') {
            return null;
        }

        foreach (self::KNOWN as $needle => $label) {
            if (str_contains($lower, $needle)) {
                return $label;
            }
        }

        return null;
    }
}
