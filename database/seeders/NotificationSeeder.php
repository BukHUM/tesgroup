<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Notification;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample notifications
        $notifications = [
            [
                'type' => 'transaction_created',
                'title' => 'รายการใหม่ถูกสร้าง',
                'message' => 'รายการขนส่ง #TXN001 จาก โรงพยาบาลกรุงเทพ ไป โรงกำจัดมูลฝอย ABC',
                'data' => [
                    'transaction_id' => 1,
                    'ref_no' => 'TXN001',
                    'hospital_name' => 'โรงพยาบาลกรุงเทพ',
                    'factory_name' => 'โรงกำจัดมูลฝอย ABC'
                ],
                'user_id' => null, // Global notification
                'is_read' => false,
                'created_at' => now()->subMinutes(5)
            ],
            [
                'type' => 'system_update',
                'title' => 'อัพเดตระบบ',
                'message' => 'ระบบได้รับการอัพเดตเวอร์ชันใหม่ พร้อมฟีเจอร์การแจ้งเตือน',
                'data' => [
                    'version' => '1.1.0',
                    'features' => ['notifications', 'real-time_updates']
                ],
                'user_id' => null,
                'is_read' => false,
                'created_at' => now()->subHours(2)
            ],
            [
                'type' => 'transaction_updated',
                'title' => 'รายการถูกอัพเดต',
                'message' => 'รายการขนส่ง #TXN002 ได้รับการอัพเดตสถานะเป็น "เสร็จสิ้น"',
                'data' => [
                    'transaction_id' => 2,
                    'ref_no' => 'TXN002',
                    'status' => 'completed'
                ],
                'user_id' => null,
                'is_read' => true,
                'read_at' => now()->subMinutes(10),
                'created_at' => now()->subHours(1)
            ],
            [
                'type' => 'maintenance',
                'title' => 'แจ้งเตือนการบำรุงรักษา',
                'message' => 'ระบบจะปิดปรับปรุงในวันอาทิตย์ที่ 29 กันยายน 2567 เวลา 02:00-04:00 น.',
                'data' => [
                    'maintenance_date' => '2024-09-29',
                    'start_time' => '02:00',
                    'end_time' => '04:00'
                ],
                'user_id' => null,
                'is_read' => false,
                'created_at' => now()->subDays(1)
            ]
        ];

        foreach ($notifications as $notification) {
            Notification::create($notification);
        }
    }
}
