<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\WasteType;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateWasteTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $wasteType = $this->routeWasteType();

        // Missing id → let the controller return 404 via findOrFail.
        if ($wasteType === null) {
            return true;
        }

        return $this->user()?->can('update', $wasteType) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'waste_name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'inactive' => ['required', 'integer', 'in:0,1'],
        ];
    }

    private function routeWasteType(): ?WasteType
    {
        $id = $this->route('id') ?? $this->route('waste_type') ?? $this->route('wasteType');

        if ($id instanceof WasteType) {
            return $id;
        }

        if ($id === null || $id === '') {
            return null;
        }

        return WasteType::query()->find($id);
    }
}
