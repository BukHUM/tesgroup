<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreOfflineTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_txn_id' => 'required|uuid',
            'hospital_id' => 'required|integer|min:1',
            'factory_id' => 'required|integer|min:1',
            'driver_id' => 'required|integer|min:1',
            'doc_date' => 'required|date',
            'waste_type_id' => 'required|integer|min:1',
            'tankcar' => 'nullable|in:N,Y,X',
            'qty' => 'nullable|integer|min:0',
            'car_id' => 'nullable|integer|min:0',
            'route_parent_zone_id' => 'nullable|integer|min:1',
            'is_emergency_origin' => 'nullable|boolean',
            'workers' => 'nullable|array',
        ];
    }
}
