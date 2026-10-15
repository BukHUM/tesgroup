<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesSettingsAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class TestLinePushRequest extends FormRequest
{
    use AuthorizesSettingsAccess;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'hospital_id' => ['required', 'integer', Rule::exists('tb_hospital', 'id')->where('inactive', 0)],
            'line_user_id' => ['nullable', 'string', 'max:64', 'regex:/^U[a-zA-Z0-9]+$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'line_user_id.regex' => 'LINE userId ต้องขึ้นต้นด้วย U',
        ];
    }
}
