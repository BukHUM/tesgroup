<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesEquipmentAssignment;
use App\Models\Printer;
use App\Support\EquipmentFormRules;
use App\Support\EquipmentInventoryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePrinterRequest extends FormRequest
{
    use ValidatesEquipmentAssignment;

    public function authorize(): bool
    {
        $printer = $this->route('printer');

        return $printer instanceof Printer
            && ($this->user()?->can('update', $printer) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $printer = $this->route('printer');
        $id = $printer instanceof Printer ? $printer->id : null;

        return array_merge([
            'brand' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'serial_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tb_printers', 'serial_number')->ignore($id),
            ],
            'printer_type' => ['required', 'string', 'max:255'],
            'print_speed' => ['nullable', 'string', 'max:255'],
            'resolution' => ['nullable', 'string', 'max:255'],
            'paper_size' => ['nullable', 'string', 'max:255'],
            'connectivity' => ['nullable', 'string', 'max:255'],
            'status' => EquipmentInventoryStatus::validationRule(),
        ], EquipmentFormRules::notes(), $this->equipmentAssignmentRules());
    }
}
