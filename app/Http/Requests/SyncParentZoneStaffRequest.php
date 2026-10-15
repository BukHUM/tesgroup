<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesParentZoneUpdate;
use Illuminate\Foundation\Http\FormRequest;

final class SyncParentZoneStaffRequest extends FormRequest
{
    use AuthorizesParentZoneUpdate;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer'],
        ];
    }
}
