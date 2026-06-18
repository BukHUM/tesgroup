<?php

/**
 * แผนก/ตำแหน่งที่ไม่ให้ผู้ใช้ทั่วไปมอบให้ตนเองหรือผู้อื่น (ยกเว้นแอดมิน)
 *
 * แผนกที่ note มีคำว่า "ไม่ให้ผู้ใช้เลือก" ถูกกรองใน User::canSelectDepartmentForUser() ด้วย
 */
return [

    'assign_blocked_department_ids' => [
        'ADM',
    ],

];
