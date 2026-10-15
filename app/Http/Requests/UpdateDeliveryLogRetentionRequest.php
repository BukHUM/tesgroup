<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesSettingsAccess;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateDeliveryLogRetentionRequest extends FormRequest
{
    use AuthorizesSettingsAccess;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'days' => ['required', 'integer', 'min:7', 'max:365'],
        ];
    }
}
