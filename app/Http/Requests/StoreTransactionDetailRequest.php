<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Transaction;
use App\Support\TransactionDetailFormRules;
use Illuminate\Foundation\Http\FormRequest;

final class StoreTransactionDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction
            && ($this->user()?->can('update', $transaction) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return TransactionDetailFormRules::store();
    }
}
