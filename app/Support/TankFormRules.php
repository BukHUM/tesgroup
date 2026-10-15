<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\TankOption;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

final class TankFormRules
{
    /**
     * @return array<int, mixed>
     */
    public static function color(?string $currentColor = null): array
    {
        $rules = ['required', 'string', 'max:50'];
        $names = self::allowedColorNames($currentColor);
        if ($names->isNotEmpty()) {
            $rules[] = Rule::in($names->all());
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'tank_code.required' => 'กรุณากรอกรหัสถัง',
            'tank_code.min' => 'รหัสถังต้องมีอย่างน้อย 5 ตัวอักษร',
            'tank_code.max' => 'รหัสถังยาวเกินไป (สูงสุด 50 ตัวอักษร)',
            'tank_code.unique' => 'รหัสถังนี้มีในระบบแล้ว',
            'tank_weight.required' => 'กรุณากรอกน้ำหนักถังเปล่า',
            'color.required' => 'กรุณาเลือกสีถัง',
            'color.in' => 'กรุณาเลือกสีถังจากรายการ',
        ];
    }

    /**
     * @return Collection<int, string>
     */
    public static function allowedColorNames(?string $includeCurrent = null): Collection
    {
        if (SchemaCache::hasTable('tb_tank_option')) {
            $names = TankOption::query()
                ->active()
                ->ofType(TankOption::TYPE_COLOR)
                ->orderBy('name')
                ->pluck('name');
        } else {
            $names = collect();
        }

        if ($names->isEmpty()) {
            $names = collect(['แดง', 'เหลือง', 'เขียว', 'น้ำเงิน', 'ส้ม', 'ดำ', 'ขาว']);
        }

        $currentValue = trim((string) $includeCurrent);
        if ($currentValue !== '' && ! $names->contains($currentValue)) {
            $names->push($currentValue);
        }

        return $names->sort()->values();
    }
}
