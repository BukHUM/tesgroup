<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Support\EquipmentFormRules;

trait ValidatesEquipmentAssignment
{
    /**
     * @return array<string, mixed>
     */
    protected function equipmentAssignmentRules(): array
    {
        return array_merge(
            EquipmentFormRules::routeZones(),
            EquipmentFormRules::photo(),
        );
    }
}
