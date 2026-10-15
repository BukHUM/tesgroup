<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ParentZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreParentZoneRegionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ParentZone::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'parent_zone_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('tb_parent_zone', 'parent_zone_code'),
            ],
            'parent_zone_name' => ['required', 'string', 'max:255'],
            'inactive' => ['boolean'],
        ];
    }
}
