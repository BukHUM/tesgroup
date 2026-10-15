<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesEquipmentAssignment;
use App\Models\TankQrcode;
use App\Support\TankFormRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreTankRequest extends FormRequest
{
    use ValidatesEquipmentAssignment;

    public function authorize(): bool
    {
        return $this->user()?->can('create', TankQrcode::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge([
            'tank_code' => [
                'required',
                'string',
                'min:5',
                'max:50',
                Rule::unique('tb_tank_qrcde', 'tank_code'),
            ],
            'tank_name' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'numeric', 'min:0'],
            'tank_weight' => ['required', 'numeric', 'min:0', 'max:999999'],
            'material' => ['nullable', 'string', 'max:100'],
            'color' => TankFormRules::color(),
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
