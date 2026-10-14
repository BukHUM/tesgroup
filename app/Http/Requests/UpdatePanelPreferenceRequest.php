<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\PanelState;
use Illuminate\Foundation\Http\FormRequest;

final class UpdatePanelPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:100', 'regex:'.PanelState::KEY_PATTERN],
            'expanded' => ['required', 'boolean'],
        ];
    }
}
