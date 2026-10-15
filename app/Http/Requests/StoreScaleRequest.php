<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesEquipmentAssignment;
use App\Models\Scale;
use App\Support\EquipmentFormRules;
use App\Support\EquipmentInventoryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreScaleRequest extends FormRequest
{
    use ValidatesEquipmentAssignment;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Scale::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge([
            'brand' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'serial_number' => ['required', 'string', 'max:255', Rule::unique('tb_scales', 'serial_number')],
            'scale_type' => ['required', 'string', 'max:255'],
            'max_capacity' => ['required', 'numeric', 'min:0.1'],
            'accuracy' => ['nullable', 'string', 'max:255'],
            'display_type' => ['nullable', 'string', 'max:255'],
            'power_source' => ['nullable', 'string', 'max:255'],
            'hospital_id' => ['nullable', 'integer', 'exists:tb_hospital,id'],
            'department' => ['nullable', 'string', 'max:255'],
            'location_detail' => ['nullable', 'string', 'max:2000'],
            'status' => EquipmentInventoryStatus::validationRule(),
        ], EquipmentFormRules::notes(), $this->equipmentAssignmentRules());
    }
}
