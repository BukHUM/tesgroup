<?php

return [
    'accepted' => 'กรุณายอมรับ :attribute',
    'required' => 'กรุณากรอก :attribute',
    'string' => ':attribute ต้องเป็นข้อความ',
    'max' => [
        'string' => ':attribute ต้องไม่เกิน :max ตัวอักษร',
    ],
    'unique' => ':attribute นี้มีในระบบแล้ว กรุณาใช้ค่าอื่น',
    'integer' => ':attribute ต้องเป็นตัวเลขจำนวนเต็ม',
    'in' => 'ค่า :attribute ที่เลือกไม่ถูกต้อง',
    'regex' => 'รูปแบบ :attribute ไม่ถูกต้อง',
    'date' => ':attribute ต้องเป็นวันที่ที่ถูกต้อง',
    'date_format' => 'รูปแบบ :attribute ไม่ถูกต้อง',
    'after_or_equal' => ':attribute ต้องไม่ก่อน :date',

    'attributes' => [
        'doc_date' => 'วันที่เข้าเก็บขน',
        'time_in' => 'เวลาเข้า',
        'time_out' => 'เวลาออก',
        'tankcar' => 'สถานะการขนย้ายถัง',
        'line_user_id' => 'LINE userId',
        'type_name' => 'ชื่อประเภทโรงพยาบาล',
        'parent_zone_code' => 'รหัสสาย',
        'parent_zone_name' => 'รายละเอียดสายงาน',
        'parent_id' => 'ภูมิภาค',
        'hospital_type' => 'ประเภทโรงพยาบาล',
        'hospital_name' => 'ชื่อโรงพยาบาล',
        'inactive' => 'สถานะ',
    ],
];
