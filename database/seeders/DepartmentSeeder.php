<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            [
                'id' => 1,
                'inactive' => 0,
                'dep_id' => '101',
                'dep_name' => 'พนักงานเก็บขน',
                'note' => null,
                'web_login' => 'N',
                'web_user' => 'N',
                'web_hospital' => 'N',
                'web_factory' => 'N',
                'web_tank' => 'N',
                'web_waste_type' => 'N',
                'web_transection' => 'N',
                'web_qrcode' => 'N',
                'web_report' => 'N',
            ],
            [
                'id' => 2,
                'inactive' => 0,
                'dep_id' => '201',
                'dep_name' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ EQM',
                'note' => null,
                'web_login' => 'Y',
                'web_user' => 'Y,NEW,UPDATE',
                'web_hospital' => 'Y,NEW,UPDATE',
                'web_factory' => 'Y,NEW,UPDATE',
                'web_tank' => 'N',
                'web_waste_type' => 'Y,NEW,UPDATE',
                'web_transection' => 'Y,NEW,UPDATE',
                'web_qrcode' => 'Y,NEW,UPDATE',
                'web_report' => 'Y',
            ],
            [
                'id' => 3,
                'inactive' => 0,
                'dep_id' => '301',
                'dep_name' => 'ผู้บริหารฝ่าย EQM',
                'note' => 'ไม่ให้ผู้ใช้เลือกตำแหน่งนี้',
                'web_login' => 'Y',
                'web_user' => 'Y,NEW,UPDATE',
                'web_hospital' => 'Y,NEW,UPDATE',
                'web_factory' => 'Y,NEW,UPDATE',
                'web_tank' => 'N',
                'web_waste_type' => 'Y,NEW,UPDATE',
                'web_transection' => 'Y,NEW,UPDATE',
                'web_qrcode' => 'Y,NEW,UPDATE',
                'web_report' => 'Y',
            ],
            [
                'id' => 4,
                'inactive' => 0,
                'dep_id' => '401',
                'dep_name' => 'ฝ่ายบริหาร',
                'note' => 'ไม่ให้ผู้ใช้เลือกตำแหน่งนี้',
                'web_login' => 'Y',
                'web_user' => 'Y,NEW,UPDATE',
                'web_hospital' => 'Y,NEW,UPDATE',
                'web_factory' => 'Y,NEW,UPDATE',
                'web_tank' => 'N',
                'web_waste_type' => 'Y,NEW,UPDATE',
                'web_transection' => 'Y,NEW,UPDATE',
                'web_qrcode' => 'Y,NEW,UPDATE',
                'web_report' => 'Y',
            ],
            [
                'id' => 5,
                'inactive' => 0,
                'dep_id' => '501',
                'dep_name' => 'พนักงานขับรถ',
                'note' => null,
                'web_login' => 'N',
                'web_user' => 'N',
                'web_hospital' => 'N',
                'web_factory' => 'N',
                'web_tank' => 'N',
                'web_waste_type' => 'N',
                'web_transection' => 'N',
                'web_qrcode' => 'N',
                'web_report' => 'N',
            ],
            [
                'id' => 6,
                'inactive' => 0,
                'dep_id' => '601',
                'dep_name' => 'เจ้าหน้าที่ฝ่ายปฏิบัติการ PQM',
                'note' => null,
                'web_login' => 'Y',
                'web_user' => 'N',
                'web_hospital' => 'N',
                'web_factory' => 'N',
                'web_tank' => 'N',
                'web_waste_type' => 'N',
                'web_transection' => 'N',
                'web_qrcode' => 'N',
                'web_report' => 'Y',
            ],
        ];

        foreach ($departments as $department) {
            Department::create($department);
        }
    }
}
