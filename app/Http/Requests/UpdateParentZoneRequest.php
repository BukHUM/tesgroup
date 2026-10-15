<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ParentZone;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class UpdateParentZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        $parentZone = $this->routeParentZone();

        return $parentZone instanceof ParentZone
            && ($this->user()?->can('update', $parentZone) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $parentZone = $this->routeParentZone();
        $excludeId = $parentZone?->id;

        return [
            'zone_kind' => ['required', 'in:region,route'],
            'applies_all_regions' => ['nullable', 'boolean'],
            'parent_zone_code' => [
                Rule::requiredIf(fn () => $this->input('zone_kind') === 'route'),
                'nullable',
                'string',
                'max:50',
            ],
            'parent_zone_name' => ['required', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(function ($q) use ($excludeId) {
                    $q->whereNull('parent_id');
                    if ($excludeId !== null) {
                        $q->where('id', '!=', $excludeId);
                    }
                }),
            ],
            'inactive' => ['boolean'],
            'mobile_allow_outside_factory_checkin' => ['nullable', 'boolean'],
            'mobile_skip_tank_on_truck' => ['nullable', 'boolean'],
            'hospital_type_ids' => [
                Rule::requiredIf(fn () => $this->input('zone_kind') === 'route' && $this->boolean('applies_all_regions')),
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
            'hospital_type_ids.required' => 'กรุณาเลือกประเภทโรงพยาบาลอย่างน้อย 1 รายการ',
            'hospital_type_ids.min' => 'กรุณาเลือกประเภทโรงพยาบาลอย่างน้อย 1 รายการ',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $exception = (new ValidationException($validator))->errorBag($this->errorBag);
        $parentZone = $this->routeParentZone();

        if ($parentZone instanceof ParentZone
            && ($parentZone->isRoute() || $this->input('zone_kind') === 'route')) {
            $exception->redirectTo($this->routeFormRedirectUrl($parentZone));
        }

        throw $exception;
    }

    private function routeParentZone(): ?ParentZone
    {
        $zone = $this->route('parent_zone') ?? $this->route('parentZone');

        return $zone instanceof ParentZone ? $zone : null;
    }

    private function routeFormRedirectUrl(ParentZone $route): string
    {
        $returnTo = (string) $this->input('return_to', '');
        if ($returnTo !== '' && $route->isRoute()) {
            $path = parse_url($returnTo, PHP_URL_PATH) ?? '';
            $expected = parse_url(route('parent-zones.show', $route), PHP_URL_PATH) ?? '';
            if (rtrim((string) $path, '/') === rtrim((string) $expected, '/')) {
                return $returnTo.(str_contains($returnTo, '?') ? '&' : '?').'open=edit';
            }
        }

        return route('parent-zones.routes.index', [
            'open' => 'edit',
            'route' => $route->id,
        ]);
    }
}
