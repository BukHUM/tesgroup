<?php

declare(strict_types=1);

namespace App\Support;

final class EquipmentFormRules
{
    /**
     * @return array<string, string>
     */
    public static function photo(): array
    {
        return [
            'photo' => 'nullable|image|max:4096|mimes:jpeg,jpg,png,webp',
            'remove_equipment_photo' => 'sometimes|boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function routeZones(): array
    {
        return [
            'route_zone_ids' => 'nullable|array',
            'route_zone_ids.*' => 'integer',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function notes(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Strip upload / route-sync keys from Form Request validated() for Model::create/update.
     *
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $except
     * @return array<string, mixed>
     */
    public static function attributesForModel(array $validated, array $except = []): array
    {
        $defaultExcept = [
            'photo',
            'remove_equipment_photo',
            'route_zone_ids',
            'route_parent_zone_id',
            'generate_qr',
            'qr_code',
            'parent_zone_id',
        ];

        return collect($validated)
            ->except(array_values(array_unique(array_merge($defaultExcept, $except))))
            ->all();
    }
}
