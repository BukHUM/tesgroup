<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesSettingsAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ApplyNotificationRulesPresetRequest extends FormRequest
{
    use AuthorizesSettingsAccess;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'preset' => ['required', 'string', Rule::in(['production', 'quiet'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'preset.in' => 'Preset ไม่ถูกต้อง',
        ];
    }
}
