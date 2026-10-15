<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\HospitalType;
use App\Support\HospitalTypeFormRules;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateHospitalTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->route('hospital_type') ?? $this->route('hospitalType');

        return $type instanceof HospitalType
            && ($this->user()?->can('update', $type) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $type = $this->route('hospital_type') ?? $this->route('hospitalType');
        $ignoreId = $type instanceof HospitalType ? $type->id : null;

        return array_merge(HospitalTypeFormRules::name($ignoreId), [
            'inactive' => ['required', 'integer', 'in:0,1'],
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge(HospitalTypeFormRules::messages(), [
            'inactive.required' => 'กรุณาเลือกสถานะ',
            'inactive.in' => 'สถานะไม่ถูกต้อง',
        ]);
    }
}
