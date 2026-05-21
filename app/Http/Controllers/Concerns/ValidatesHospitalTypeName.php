<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Validation\Rule;

trait ValidatesHospitalTypeName
{
    /**
     * @return array<string, mixed>
     */
    protected function hospitalTypeNameRules(?int $ignoreId = null): array
    {
        $unique = Rule::unique('tb_hospital_type', 'type_name');
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        return [
            'type_name' => [
                'required',
                'string',
                'max:50',
                $unique,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function hospitalTypeNameMessages(): array
    {
        return [
            'type_name.required' => 'กรุณากรอกชื่อประเภทโรงพยาบาล',
            'type_name.string' => 'ชื่อประเภทโรงพยาบาลต้องเป็นข้อความ',
            'type_name.max' => 'ชื่อประเภทโรงพยาบาลต้องไม่เกิน 50 ตัวอักษร',
            'type_name.unique' => 'ชื่อประเภทโรงพยาบาลนี้มีในระบบแล้ว กรุณาใช้ชื่ออื่น หรือเลือกจากรายการเดิมในฟอร์มโรงพยาบาล',
        ];
    }
}
