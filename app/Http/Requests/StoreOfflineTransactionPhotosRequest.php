<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreOfflineTransactionPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'base64' => 'required_without:image|string',
            'image' => 'required_without:base64|string',
            'kind' => 'nullable|in:before,after,evidence',
        ];
    }
}
