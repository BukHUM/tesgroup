<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesSettingsAccess;
use App\Services\InAppNotificationRetentionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateInAppNotificationRetentionRequest extends FormRequest
{
    use AuthorizesSettingsAccess;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $allowed = app(InAppNotificationRetentionService::class)->allowedDays();

        return [
            'retention_days' => ['required', 'integer', Rule::in($allowed)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'retention_days.required' => 'กรุณาเลือกจำนวนวัน',
            'retention_days.in' => 'จำนวนวันไม่ถูกต้อง',
        ];
    }
}
