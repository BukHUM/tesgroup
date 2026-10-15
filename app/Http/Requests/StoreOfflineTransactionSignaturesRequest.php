<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreOfflineTransactionSignaturesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'sign_type' => 'required|in:tes,hos,fac',
            'sign_name' => 'required|string|max:255',
            'base64' => 'required_without:sign_image|string',
            'sign_image' => 'required_without:base64|string',
            'auto_confirm' => 'nullable|boolean',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'chk_address' => 'nullable|string|max:500',
        ];
    }
}
