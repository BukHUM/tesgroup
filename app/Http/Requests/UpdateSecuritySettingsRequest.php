<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\MfaPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'max_login_attempts' => ['required', 'integer', 'min:3', 'max:20'],
            'lockout_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'session_timeout_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'login_notifications' => ['nullable', 'boolean'],
            'mfa_enforce_mode' => ['required', Rule::in([MfaPolicy::MODE_OFF, MfaPolicy::MODE_ADMINS])],
            'mfa_grace_days' => ['required', 'integer', 'min:0', 'max:90'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'max_login_attempts.required' => 'กรอกว่าผิดได้กี่ครั้ง',
            'max_login_attempts.min' => 'อย่างน้อย 3 ครั้ง',
            'max_login_attempts.max' => 'ไม่เกิน 20 ครั้ง',
            'lockout_minutes.required' => 'กรอกว่าพักกี่นาที',
            'lockout_minutes.min' => 'อย่างน้อย 1 นาที',
            'lockout_minutes.max' => 'ไม่เกิน 1,440 นาที (1 วัน)',
            'session_timeout_minutes.required' => 'กรอกว่าค้างอยู่ในระบบได้นานกี่นาที',
            'session_timeout_minutes.integer' => 'ต้องเป็นตัวเลข',
            'session_timeout_minutes.min' => 'อย่างน้อย 15 นาที',
            'session_timeout_minutes.max' => 'ไม่เกิน 480 นาที (8 ชั่วโมง)',
            'mfa_enforce_mode.required' => 'เลือกการบังคับใช้ MFA',
            'mfa_grace_days.required' => 'กรอกวันผ่อนผัน',
        ];
    }

    /**
     * @return array{
     *     max_login_attempts: int,
     *     lockout_minutes: int,
     *     session_timeout_minutes: int,
     *     login_notifications: bool,
     *     mfa_enforce_mode: string,
     *     mfa_grace_days: int
     * }
     */
    public function securityPayload(): array
    {
        $validated = $this->validated();

        return [
            'max_login_attempts' => (int) $validated['max_login_attempts'],
            'lockout_minutes' => (int) $validated['lockout_minutes'],
            'session_timeout_minutes' => (int) $validated['session_timeout_minutes'],
            'login_notifications' => $this->boolean('login_notifications'),
            'mfa_enforce_mode' => (string) $validated['mfa_enforce_mode'],
            'mfa_grace_days' => (int) $validated['mfa_grace_days'],
        ];
    }
}
