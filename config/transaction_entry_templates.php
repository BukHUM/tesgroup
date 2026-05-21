<?php

/**
 * Fallback เมื่อยังไม่มีตารางเทมเพลตในฐานข้อมูล
 * จัดการเทมเพลตหลักได้ที่เมนู: บันทึกรายการ → จัดการเทมเพลต
 */
return [

    /*
    |--------------------------------------------------------------------------
    | เทมเพลตรอบเก็บ (มูลฝอย / ขยะติดเชื้อ)
    |--------------------------------------------------------------------------
    | ใช้กำหนด plan_group (และ plan_id ถ้ามี) เพื่อลดการเลือกผิด
    */
    'schedule_templates' => [
        ['code' => '', 'label' => '— เลือกเทมเพลตรอบเก็บ —', 'plan_group' => null, 'plan_id' => null, 'hint' => ''],
        ['code' => 'daily', 'label' => 'เก็บทุกวัน', 'plan_group' => 'FREQ_DAILY', 'plan_id' => null, 'hint' => 'รอบเก็บรายวัน', 'repeat_frequency' => 'daily'],
        ['code' => 'wed', 'label' => 'เก็บทุกวันพุธ', 'plan_group' => 'FREQ_WED', 'plan_id' => null, 'hint' => 'เช่น คลินิกที่กำหนดวันพุธ', 'repeat_frequency' => 'weekly'],
        ['code' => 'mon_fri', 'label' => 'เก็บจันทร์–ศุกร์', 'plan_group' => 'FREQ_MON_FRI', 'plan_id' => null, 'hint' => 'วันทำการ', 'repeat_frequency' => 'weekly'],
        ['code' => 'contract_days', 'label' => 'กำหนดวันตามสัญญา (ระบุในหมายเหตุ)', 'plan_group' => 'CONTRACT_DAYS', 'plan_id' => null, 'hint' => 'โปรดระบุวัน–เวลาในหมายเหตุด้านล่าง'],
    ],

    /*
    |--------------------------------------------------------------------------
    | เทมเพลตแผนงาน (แผน 1, แผน 2 …)
    |--------------------------------------------------------------------------
    */
    'plan_templates' => [
        ['code' => '', 'label' => '— เลือกเทมเพลตแผนงาน —', 'plan_group' => null, 'plan_id' => null, 'days_label' => ''],
        ['code' => 'plan1', 'label' => 'แผน 1', 'plan_group' => 'PLAN1', 'plan_id' => 1, 'days_label' => 'ตามแผนงานหมายเลข 1'],
        ['code' => 'plan2', 'label' => 'แผน 2', 'plan_group' => 'PLAN2', 'plan_id' => 2, 'days_label' => 'ตามแผนงานหมายเลข 2'],
        ['code' => 'plan3', 'label' => 'แผน 3', 'plan_group' => 'PLAN3', 'plan_id' => 3, 'days_label' => 'ตามแผนงานหมายเลข 3'],
    ],
];
