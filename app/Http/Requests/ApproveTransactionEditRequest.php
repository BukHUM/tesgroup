<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;

final class ApproveTransactionEditRequest extends FormRequest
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
        return [
            'approve_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
