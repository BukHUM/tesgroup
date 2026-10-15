<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction
            && ($this->user()?->can('update', $transaction) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $transaction = $this->route('transaction');
        if ($transaction instanceof Transaction) {
            $this->merge(['hospital_id' => $transaction->hospital_id]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'doc_date' => ['required', 'date', 'after_or_equal:today'],
            'route_parent_zone_id' => ['required', 'exists:tb_parent_zone,id'],
            'hospital_id' => ['required', 'exists:tb_hospital,id'],
            'factory_id' => ['required', 'exists:tb_factory,id'],
            'driver_id' => ['required', 'exists:tb_user,id'],
            'waste_type_id' => ['required', 'exists:tb_waste_type,id'],
            'tankcar' => ['required', 'in:N,Y,X'],
            'time_in' => ['required', 'date_format:H:i'],
            'time_out' => ['nullable', 'date_format:H:i'],
            'qty' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'plan_id' => ['nullable', 'integer'],
            'plan_group' => ['nullable', 'string', 'max:20'],
            'contract_id' => ['nullable', 'integer'],
            'tn_contract_id' => ['nullable', 'integer'],
            'edit_scope' => ['nullable', 'in:single,this_and_following'],
            'collection_schedule_strict' => ['nullable', 'boolean'],
            'trip_no' => ['nullable', 'integer', 'min:'.Transaction::TRIP_NO_MIN, 'max:'.Transaction::TRIP_NO_MAX],
            'allow_portal_defer' => ['nullable', 'boolean'],
        ];
    }
}
