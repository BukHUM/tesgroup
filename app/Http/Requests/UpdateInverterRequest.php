<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesEquipmentAssignment;
use App\Models\Inverter;
use App\Support\EquipmentFormRules;
use App\Support\EquipmentInventoryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateInverterRequest extends FormRequest
{
    use ValidatesEquipmentAssignment;

    public function authorize(): bool
    {
        $inverter = $this->route('inverter');

        return $inverter instanceof Inverter
            && ($this->user()?->can('update', $inverter) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $inverter = $this->route('inverter');
        $id = $inverter instanceof Inverter ? $inverter->id : null;

        return array_merge([
            'brand' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'serial_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tb_inverters', 'serial_number')->ignore($id),
            ],
            'inverter_type' => ['required', 'string', 'max:255'],
            'power_rating' => ['required', 'numeric', 'min:0.1'],
            'input_voltage' => ['required', 'numeric', 'min:0'],
            'output_voltage' => ['required', 'numeric', 'min:0'],
            'frequency' => ['nullable', 'numeric', 'min:0'],
            'efficiency' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'hospital_id' => ['nullable', 'integer', 'exists:tb_hospital,id'],
            'department' => ['nullable', 'string', 'max:255'],
            'location_detail' => ['nullable', 'string', 'max:2000'],
            'status' => EquipmentInventoryStatus::validationRule(),
        ], EquipmentFormRules::notes(), $this->equipmentAssignmentRules());
    }
}
