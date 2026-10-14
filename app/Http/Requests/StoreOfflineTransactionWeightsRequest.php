<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreOfflineTransactionWeightsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bag_mode' => 'nullable|boolean',
            'bag_count' => 'required_if:bag_mode,true|integer|min:1|max:999',
            'total_weight_kg' => 'required_if:bag_mode,true|numeric|min:0.01|max:99999',
            'lines' => 'required_unless:bag_mode,true|array',
            'lines.*.qrcode' => 'required_with:lines|string',
        ];
    }
}
