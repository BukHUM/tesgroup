<?php

namespace App\Support;

use Illuminate\Http\Request;

final class HospitalEmailPayload
{
    /** @var list<string> */
    public const LEGACY_COLUMNS = [
        'email011',
        'email012',
        'email02',
        'email03',
        'email04',
        'email05',
    ];

    /**
     * @return array<string, ?string> column => email
     */
    public static function fromRequest(Request $request): array
    {
        $out = [];
        foreach (self::LEGACY_COLUMNS as $column) {
            $value = $request->input($column);
            $out[$column] = is_string($value) ? trim($value) : null;
            if ($out[$column] === '') {
                $out[$column] = null;
            }
        }

        return $out;
    }

    /**
     * @return array<string, ?string>
     */
    public static function fromHospitalAttributes(array $attributes): array
    {
        $out = [];
        foreach (self::LEGACY_COLUMNS as $column) {
            $value = trim((string) ($attributes[$column] ?? ''));
            $out[$column] = $value !== '' ? $value : null;
        }

        return $out;
    }
}
