<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;

final class DeleteTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction
            && ($this->user()?->can('delete', $transaction) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'delete_scope' => ['nullable', 'in:single,this_and_following,entire_series'],
        ];
    }
}
