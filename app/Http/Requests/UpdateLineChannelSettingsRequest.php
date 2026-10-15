<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesSettingsAccess;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateLineChannelSettingsRequest extends FormRequest
{
    use AuthorizesSettingsAccess;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'enabled' => ['nullable', 'boolean'],
            'channel_secret' => ['nullable', 'string', 'max:500'],
            'channel_access_token' => ['nullable', 'string', 'max:2000'],
            'near_distance_km' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'webhook_enabled' => ['nullable', 'boolean'],
            'web_test_driver_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'web_test_driver_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'login_channel_id' => ['nullable', 'string', 'max:64'],
            'login_channel_secret' => ['nullable', 'string', 'max:500'],
            'liff_id' => ['nullable', 'string', 'max:64'],
        ];

        if (config('app.debug')) {
            $rules['webhook_skip_signature_verify'] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'near_distance_km' => 'ระยะใกล้ถึง (กม.)',
            'channel_secret' => 'Channel secret',
            'channel_access_token' => 'Channel access token',
        ];
    }
}
