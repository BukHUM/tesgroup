<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesParentZoneUpdate;
use Illuminate\Foundation\Http\FormRequest;

final class SyncParentZoneFactoriesRequest extends FormRequest
{
    use AuthorizesParentZoneUpdate;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'factory_ids' => ['nullable', 'array'],
            'factory_ids.*' => ['integer'],
        ];
    }
}
