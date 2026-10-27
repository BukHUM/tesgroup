<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Car;
use App\Models\Factory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class ForwardTransactionsRequest extends FormRequest
{
    public const MAX_ITEMS = 50;

    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Transaction::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $txTable = (new Transaction)->getTable();
        $carTable = (new Car)->getTable();
        $factoryTable = (new Factory)->getTable();

        return [
            'transfer_factory_id' => ['required', 'integer', 'exists:'.$factoryTable.',id'],
            'trailer_car_id' => ['nullable', 'integer', 'exists:'.$carTable.',id'],
            'head_car_id' => ['nullable', 'integer', 'exists:'.$carTable.',id'],
            'driver_id' => ['nullable', 'integer', 'exists:'.(new User)->getTable().',id'],
            'destination_factory_id' => ['nullable', 'integer', 'exists:'.$factoryTable.',id'],
            'photo' => ['nullable', 'image', 'max:5120'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.transaction_id' => ['required', 'integer', 'distinct', 'exists:'.$txTable.',id'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'กรุณาเลือกรายการที่จะส่งต่ออย่างน้อย 1 รายการ',
            'items.max' => 'ส่งต่อได้ครั้งละไม่เกิน '.self::MAX_ITEMS.' รายการ',
            'items.*.transaction_id.distinct' => 'มีรายการซ้ำในที่เลือก',
        ];
    }
}
