<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\WasteType;
use Illuminate\Foundation\Http\FormRequest;

final class StoreWasteTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', WasteType::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'waste_name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
