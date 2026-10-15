<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ParentZone;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class StoreParentZoneRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ParentZone::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'parent_ids' => ['nullable', 'array', 'min:1'],
            'parent_ids.*' => [
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(fn ($q) => $q->whereNull('parent_id')),
            ],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(fn ($q) => $q->whereNull('parent_id')),
            ],
            'apply_all_regions' => ['nullable', 'boolean'],
            'parent_zone_code' => ['required', 'string', 'max:50'],
            'parent_zone_name' => ['required', 'string', 'max:255'],
            'inactive' => ['boolean'],
            'mobile_allow_outside_factory_checkin' => ['nullable', 'boolean'],
            'mobile_skip_tank_on_truck' => ['nullable', 'boolean'],
            'hospital_type_ids' => [
                Rule::requiredIf(fn () => $this->boolean('apply_all_regions')),
                'nullable',
                'array',
                'min:1',
            ],
            'hospital_type_ids.*' => [
                'integer',
                Rule::exists('tb_hospital_type', 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'thailand_province_ids' => ['nullable', 'array'],
            'thailand_province_ids.*' => [
                'integer',
                Rule::exists('tb_thailand_province', 'id')->where(fn ($q) => $q->where('inactive', false)),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'parent_ids.min' => 'กรุณาเลือกภูมิภาคอย่างน้อย 1 รายการ',
            'hospital_type_ids.required' => 'กรุณาเลือกประเภทโรงพยาบาลอย่างน้อย 1 รายการ',
            'hospital_type_ids.min' => 'กรุณาเลือกประเภทโรงพยาบาลอย่างน้อย 1 รายการ',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw (new ValidationException($validator))
            ->errorBag($this->errorBag)
            ->redirectTo(route('parent-zones.routes.index', ['open' => 'create']));
    }
}
