<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\HospitalType;
use App\Support\HospitalTypeFormRules;
use Illuminate\Foundation\Http\FormRequest;

final class StoreHospitalTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', HospitalType::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return HospitalTypeFormRules::name();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return HospitalTypeFormRules::messages();
    }
}
