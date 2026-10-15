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
}
