<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesSettingsAccess;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateDispatcherToggleRequest extends FormRequest
{
    use AuthorizesSettingsAccess;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['nullable', 'boolean'],
        ];
    }
}
