<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\TransactionDtl;

final class TransactionDetailFormRules
{
    /**
     * @return array<string, mixed>
     */
    public static function store(): array
    {
        $weightMax = TransactionDtl::WEIGHT_MAX_KG;

        return [
            'waste_type_id' => ['required', 'exists:tb_waste_type,id'],
            'qr_id' => ['required', 'integer'],
            'tank_weight' => ['required', 'numeric', 'min:0', 'max:'.$weightMax],
            'waste_weight' => ['required', 'numeric', 'min:0', 'max:'.$weightMax],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function update(): array
    {
        return array_merge(self::store(), [
            'is_scan' => ['nullable', 'in:Y,N'],
        ]);
    }
}
