<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Support\TransactionDetailFormRules;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateTransactionDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');
        $detail = $this->route('detail');

        return $transaction instanceof Transaction
            && $detail instanceof TransactionDtl
            && (int) $detail->transaction_id === (int) $transaction->id
            && ($this->user()?->can('update', $transaction) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return TransactionDetailFormRules::update();
    }
}
