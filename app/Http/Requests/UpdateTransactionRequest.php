<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Transaction;
use App\Support\TransactionDeliveryRules;
use App\Support\TransactionTimeRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            if (! $this->filled('delivery_mode') && $transaction->delivery_mode) {
                $this->merge(['delivery_mode' => $transaction->delivery_mode]);
            }
        }

        TransactionTimeRules::normalizeRequestTimes($this);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return TransactionDeliveryRules::merge([
            'doc_date' => ['required', 'date', 'after_or_equal:today'],
            'route_parent_zone_id' => ['required', 'exists:tb_parent_zone,id'],
            'hospital_id' => ['required', 'exists:tb_hospital,id'],
            'factory_id' => ['required', 'exists:tb_factory,id'],
            'driver_id' => ['required', 'exists:tb_user,id'],
            'waste_type_id' => ['required', 'exists:tb_waste_type,id'],
            'tankcar' => ['required', 'in:N,Y,X'],
            'time_in' => TransactionTimeRules::timeIn($this),
            'time_out' => TransactionTimeRules::timeOut(),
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
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $v) => TransactionDeliveryRules::afterValidation($v));
    }
}
