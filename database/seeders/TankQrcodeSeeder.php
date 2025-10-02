<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TankQrcodeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tanks = [
            // ถังขยะติดเชื้อขนาดเล็ก
            [
                'tank_code' => 'T001',
                'tank_name' => 'ถังขยะติดเชื้อขนาดเล็ก',
                'qrcode' => 'QR-T001',
                'capacity' => 50.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'สำหรับขยะติดเชื้อขนาดเล็ก',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(30),
                'updated_at' => Carbon::now()->subDays(30),
            ],
            [
                'tank_code' => 'T002',
                'tank_name' => 'ถังขยะติดเชื้อขนาดเล็ก',
                'qrcode' => 'QR-T002',
                'capacity' => 50.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'สำหรับขยะติดเชื้อขนาดเล็ก',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(29),
                'updated_at' => Carbon::now()->subDays(29),
            ],
            [
                'tank_code' => 'T003',
                'tank_name' => 'ถังขยะติดเชื้อขนาดเล็ก',
                'qrcode' => 'QR-T003',
                'capacity' => 50.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'สำหรับขยะติดเชื้อขนาดเล็ก',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(28),
                'updated_at' => Carbon::now()->subDays(28),
            ],

            // ถังขยะติดเชื้อขนาดกลาง
            [
                'tank_code' => 'T004',
                'tank_name' => 'ถังขยะติดเชื้อขนาดกลาง',
                'qrcode' => 'QR-T004',
                'capacity' => 120.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'สำหรับขยะติดเชื้อขนาดกลาง',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(27),
                'updated_at' => Carbon::now()->subDays(27),
            ],
            [
                'tank_code' => 'T005',
                'tank_name' => 'ถังขยะติดเชื้อขนาดกลาง',
                'qrcode' => 'QR-T005',
                'capacity' => 120.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'สำหรับขยะติดเชื้อขนาดกลาง',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(26),
                'updated_at' => Carbon::now()->subDays(26),
            ],
            [
                'tank_code' => 'T006',
                'tank_name' => 'ถังขยะติดเชื้อขนาดกลาง',
                'qrcode' => 'QR-T006',
                'capacity' => 120.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'สำหรับขยะติดเชื้อขนาดกลาง',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(25),
                'updated_at' => Carbon::now()->subDays(25),
            ],

            // ถังขยะติดเชื้อขนาดใหญ่
            [
                'tank_code' => 'T007',
                'tank_name' => 'ถังขยะติดเชื้อขนาดใหญ่',
                'qrcode' => 'QR-T007',
                'capacity' => 240.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'สำหรับขยะติดเชื้อขนาดใหญ่',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(24),
                'updated_at' => Carbon::now()->subDays(24),
            ],
            [
                'tank_code' => 'T008',
                'tank_name' => 'ถังขยะติดเชื้อขนาดใหญ่',
                'qrcode' => 'QR-T008',
                'capacity' => 240.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'สำหรับขยะติดเชื้อขนาดใหญ่',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(23),
                'updated_at' => Carbon::now()->subDays(23),
            ],

            // ถังขยะอันตรายขนาดเล็ก
            [
                'tank_code' => 'H001',
                'tank_name' => 'ถังขยะอันตรายขนาดเล็ก',
                'qrcode' => 'QR-H001',
                'capacity' => 30.00,
                'material' => 'โลหะ',
                'color' => 'เหลือง',
                'note' => 'สำหรับขยะอันตรายขนาดเล็ก',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(22),
                'updated_at' => Carbon::now()->subDays(22),
            ],
            [
                'tank_code' => 'H002',
                'tank_name' => 'ถังขยะอันตรายขนาดเล็ก',
                'qrcode' => 'QR-H002',
                'capacity' => 30.00,
                'material' => 'โลหะ',
                'color' => 'เหลือง',
                'note' => 'สำหรับขยะอันตรายขนาดเล็ก',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(21),
                'updated_at' => Carbon::now()->subDays(21),
            ],

            // ถังขยะอันตรายขนาดกลาง
            [
                'tank_code' => 'H003',
                'tank_name' => 'ถังขยะอันตรายขนาดกลาง',
                'qrcode' => 'QR-H003',
                'capacity' => 100.00,
                'material' => 'โลหะ',
                'color' => 'เหลือง',
                'note' => 'สำหรับขยะอันตรายขนาดกลาง',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(20),
                'updated_at' => Carbon::now()->subDays(20),
            ],
            [
                'tank_code' => 'H004',
                'tank_name' => 'ถังขยะอันตรายขนาดกลาง',
                'qrcode' => 'QR-H004',
                'capacity' => 100.00,
                'material' => 'โลหะ',
                'color' => 'เหลือง',
                'note' => 'สำหรับขยะอันตรายขนาดกลาง',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(19),
                'updated_at' => Carbon::now()->subDays(19),
            ],

            // ถังขยะทั่วไปขนาดเล็ก
            [
                'tank_code' => 'G001',
                'tank_name' => 'ถังขยะทั่วไปขนาดเล็ก',
                'qrcode' => 'QR-G001',
                'capacity' => 60.00,
                'material' => 'พลาสติก',
                'color' => 'เขียว',
                'note' => 'สำหรับขยะทั่วไปขนาดเล็ก',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(18),
                'updated_at' => Carbon::now()->subDays(18),
            ],
            [
                'tank_code' => 'G002',
                'tank_name' => 'ถังขยะทั่วไปขนาดเล็ก',
                'qrcode' => 'QR-G002',
                'capacity' => 60.00,
                'material' => 'พลาสติก',
                'color' => 'เขียว',
                'note' => 'สำหรับขยะทั่วไปขนาดเล็ก',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(17),
                'updated_at' => Carbon::now()->subDays(17),
            ],

            // ถังขยะทั่วไปขนาดกลาง
            [
                'tank_code' => 'G003',
                'tank_name' => 'ถังขยะทั่วไปขนาดกลาง',
                'qrcode' => 'QR-G003',
                'capacity' => 120.00,
                'material' => 'พลาสติก',
                'color' => 'เขียว',
                'note' => 'สำหรับขยะทั่วไปขนาดกลาง',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(16),
                'updated_at' => Carbon::now()->subDays(16),
            ],
            [
                'tank_code' => 'G004',
                'tank_name' => 'ถังขยะทั่วไปขนาดกลาง',
                'qrcode' => 'QR-G004',
                'capacity' => 120.00,
                'material' => 'พลาสติก',
                'color' => 'เขียว',
                'note' => 'สำหรับขยะทั่วไปขนาดกลาง',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(15),
                'updated_at' => Carbon::now()->subDays(15),
            ],

            // ถังขยะรีไซเคิล
            [
                'tank_code' => 'R001',
                'tank_name' => 'ถังขยะรีไซเคิล',
                'qrcode' => 'QR-R001',
                'capacity' => 120.00,
                'material' => 'พลาสติก',
                'color' => 'น้ำเงิน',
                'note' => 'สำหรับขยะรีไซเคิล',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(14),
                'updated_at' => Carbon::now()->subDays(14),
            ],
            [
                'tank_code' => 'R002',
                'tank_name' => 'ถังขยะรีไซเคิล',
                'qrcode' => 'QR-R002',
                'capacity' => 120.00,
                'material' => 'พลาสติก',
                'color' => 'น้ำเงิน',
                'note' => 'สำหรับขยะรีไซเคิล',
                'inactive' => 0,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(13),
                'updated_at' => Carbon::now()->subDays(13),
            ],

            // ถังขยะที่หยุดใช้งาน
            [
                'tank_code' => 'T009',
                'tank_name' => 'ถังขยะติดเชื้อขนาดกลาง (หยุดใช้งาน)',
                'qrcode' => 'QR-T009',
                'capacity' => 120.00,
                'material' => 'พลาสติก',
                'color' => 'แดง',
                'note' => 'ถังขยะที่หยุดใช้งาน - ต้องซ่อมแซม',
                'inactive' => 1,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(12),
                'updated_at' => Carbon::now()->subDays(12),
            ],
            [
                'tank_code' => 'H005',
                'tank_name' => 'ถังขยะอันตรายขนาดเล็ก (หยุดใช้งาน)',
                'qrcode' => 'QR-H005',
                'capacity' => 30.00,
                'material' => 'โลหะ',
                'color' => 'เหลือง',
                'note' => 'ถังขยะที่หยุดใช้งาน - ต้องซ่อมแซม',
                'inactive' => 1,
                'update_by' => 1,
                'created_at' => Carbon::now()->subDays(11),
                'updated_at' => Carbon::now()->subDays(11),
            ],
        ];

        // Insert data into database
        foreach ($tanks as $tank) {
            DB::table('tb_tank_qrcde')->insert($tank);
        }

        $this->command->info('Tank QR Code data seeded successfully!');
        $this->command->info('Total tanks created: ' . count($tanks));
    }
}