<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesEquipmentAssignment;
use App\Models\TankQrcode;
use App\Support\TankFormRules;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateTankRequest extends FormRequest
{
    use ValidatesEquipmentAssignment;

    public function authorize(): bool
    {
        $tank = $this->route('tank');

        return $tank instanceof TankQrcode
            && ($this->user()?->can('update', $tank) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tank = $this->route('tank');
        $currentColor = $tank instanceof TankQrcode ? $tank->resolvedColor() : null;

        return array_merge([
            'tank_name' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'numeric', 'min:0'],
            'tank_weight' => ['required', 'numeric', 'min:0', 'max:999999'],
            'material' => ['nullable', 'string', 'max:100'],
            'color' => TankFormRules::color($currentColor),
            'note' => ['nullable', 'string', 'max:255'],
            'location_note' => ['nullable', 'string', 'max:500'],
            'hospital_id' => ['nullable', 'integer', 'exists:tb_hospital,id'],
        ], $this->equipmentAssignmentRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return TankFormRules::messages();
    }
}
