<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesParentZoneUpdate;
use Illuminate\Foundation\Http\FormRequest;

final class SyncParentZoneHospitalsRequest extends FormRequest
{
    use AuthorizesParentZoneUpdate;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'hospital_ids' => ['nullable', 'array'],
            'hospital_ids.*' => ['integer'],
        ];
    }
}
