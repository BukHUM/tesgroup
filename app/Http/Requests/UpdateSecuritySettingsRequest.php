<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateSecuritySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasAnyWebPermission(['settings']);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'two_factor_auth' => ['nullable', 'boolean'],
            'login_notifications' => ['nullable', 'boolean'],
            'session_timeout' => ['required', 'integer', 'min:15', 'max:480'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'session_timeout.required' => 'กรุณาระบุเวลาหมดอายุของเซสชัน',
            'session_timeout.integer' => 'เวลาหมดอายุต้องเป็นตัวเลข',
            'session_timeout.min' => 'เวลาหมดอายุต้องไม่น้อยกว่า 15 นาที',
            'session_timeout.max' => 'เวลาหมดอายุต้องไม่เกิน 480 นาที (8 ชั่วโมง)',
        ];
    }
}
