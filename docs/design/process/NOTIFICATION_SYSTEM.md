# ระบบการแจ้งเตือน (Notification System)

## ภาพรวม
ระบบการแจ้งเตือนที่พัฒนาขึ้นเพื่อแจ้งเตือนผู้ใช้เกี่ยวกับกิจกรรมต่างๆ ที่เกิดขึ้นในระบบ TES Group

## ฟีเจอร์หลัก

### 1. การแจ้งเตือนแบบ Real-time
- แสดงจำนวนการแจ้งเตือนที่ยังไม่ได้อ่านในไอคอนระฆัง
- อัพเดตอัตโนมัติทุก 30 วินาที
- แสดงการแจ้งเตือนแบบ dropdown เมื่อคลิกไอคอน

### 2. ประเภทการแจ้งเตือน
- **transaction_created**: รายการขนส่งใหม่ถูกสร้าง
- **transaction_updated**: รายการขนส่งถูกอัพเดต
- **system_update**: อัพเดตระบบ
- **maintenance**: แจ้งเตือนการบำรุงรักษา
- **feedback_ticket_created**: มีคำขอ feedback ใหม่ (แจ้งทีมจัดการคำขอ)
- **feedback_ticket_status**: เปลี่ยนสถานะคำขอ (แจ้งผู้แจ้ง)
- **feedback_ticket_reply_staff**: ทีมงานตอบกลับ (แจ้งผู้แจ้ง)
- **feedback_ticket_reply_reporter**: ผู้แจ้งตอบเพิ่ม (แจ้งทีมที่เกี่ยวข้องในเคส)

### 3. การจัดการการแจ้งเตือน
- คลิกเพื่ออ่านการแจ้งเตือน
- ลบการแจ้งเตือน
- อ่านทั้งหมดในครั้งเดียว
- แสดงเวลาที่สร้างการแจ้งเตือน

## โครงสร้างฐานข้อมูล

### ตาราง notifications
```sql
- id: Primary key
- type: ประเภทการแจ้งเตือน
- title: หัวข้อการแจ้งเตือน
- message: เนื้อหาการแจ้งเตือน
- data: ข้อมูลเพิ่มเติม (JSON)
- user_id: ID ผู้ใช้ (null = ทุกคน)
- is_read: สถานะการอ่าน
- read_at: เวลาที่อ่าน
- created_at: เวลาที่สร้าง
- updated_at: เวลาที่อัพเดต
```

## API Endpoints

### GET /api/notifications
ดึงรายการการแจ้งเตือนของผู้ใช้
```json
{
  "notifications": [...],
  "unread_count": 3
}
```

### GET /api/notifications/unread-count
ดึงจำนวนการแจ้งเตือนที่ยังไม่ได้อ่าน
```json
{
  "count": 3
}
```

### POST /api/notifications/{id}/mark-read
ทำเครื่องหมายว่าอ่านแล้ว
```json
{
  "success": true
}
```

### POST /api/notifications/mark-all-read
ทำเครื่องหมายว่าอ่านทั้งหมดแล้ว
```json
{
  "success": true
}
```

### DELETE /api/notifications/{id}
ลบการแจ้งเตือน
```json
{
  "success": true
}
```

## การใช้งาน

### 1. สร้างการแจ้งเตือนใหม่
```php
use App\Http\Controllers\NotificationController;

// สร้างการแจ้งเตือนสำหรับผู้ใช้เฉพาะ
NotificationController::createNotification(
    'transaction_created',
    'รายการใหม่ถูกสร้าง',
    'รายการขนส่ง #TXN001 ถูกสร้างแล้ว',
    $userId,
    ['transaction_id' => 1, 'ref_no' => 'TXN001']
);

// สร้างการแจ้งเตือนสำหรับทุกคน
NotificationController::createGlobalNotification(
    'system_update',
    'อัพเดตระบบ',
    'ระบบได้รับการอัพเดตเวอร์ชันใหม่',
    ['version' => '1.1.0']
);
```

### 2. การแสดงผลใน Frontend
ระบบจะโหลดการแจ้งเตือนอัตโนมัติเมื่อ:
- โหลดหน้าเว็บ
- คลิกไอคอนระฆัง
- ทุก 30 วินาที

### 3. การจัดการ UI
- ไอคอนระฆังจะแสดงจำนวนการแจ้งเตือนที่ยังไม่ได้อ่าน
- การแจ้งเตือนที่ยังไม่ได้อ่านจะมีพื้นหลังสีฟ้าอ่อน
- สามารถคลิกเพื่ออ่านหรือลบได้

## การติดตั้ง

### 1. รัน Migration
```bash
php artisan migrate
```

### 2. รัน Seeder (สำหรับข้อมูลตัวอย่าง)
```bash
php artisan db:seed --class=NotificationSeeder
```

### 3. ตรวจสอบ Routes
ตรวจสอบว่า API routes ถูกเพิ่มใน `routes/api.php` แล้ว

## การปรับแต่ง

### 1. เพิ่มประเภทการแจ้งเตือนใหม่
1. เพิ่ม type ใหม่ใน NotificationController
2. อัพเดต UI เพื่อแสดงไอคอนที่เหมาะสม
3. เพิ่มการสร้างการแจ้งเตือนใน Controller ที่เกี่ยวข้อง

### 2. ปรับแต่งการแสดงผล
แก้ไขฟังก์ชัน `updateNotificationUI()` ใน `app.blade.php`

### 3. ปรับแต่งการอัพเดตอัตโนมัติ
เปลี่ยนค่าใน `setInterval(loadNotifications, 30000)` (หน่วยเป็นมิลลิวินาที)

## ตัวอย่างการใช้งาน

### 1. แจ้งเตือนเมื่อสร้าง Transaction ใหม่
```php
// ใน TransactionController@store
NotificationController::createGlobalNotification(
    'transaction_created',
    'รายการใหม่ถูกสร้าง',
    "รายการขนส่ง #{$transaction->ref_no} จาก {$hospital->hospital_name} ไป {$factory->full_name}",
    [
        'transaction_id' => $transaction->id,
        'ref_no' => $transaction->ref_no,
        'hospital_name' => $hospital->hospital_name,
        'factory_name' => $factory->full_name
    ]
);
```

### 2. แจ้งเตือนการบำรุงรักษา
```php
NotificationController::createGlobalNotification(
    'maintenance',
    'แจ้งเตือนการบำรุงรักษา',
    'ระบบจะปิดปรับปรุงในวันอาทิตย์ที่ 29 กันยายน 2567 เวลา 02:00-04:00 น.',
    [
        'maintenance_date' => '2024-09-29',
        'start_time' => '02:00',
        'end_time' => '04:00'
    ]
);
```

## การแก้ไขปัญหา

### 1. การแจ้งเตือนไม่แสดง
- ตรวจสอบว่า migration รันสำเร็จแล้ว
- ตรวจสอบ console ใน browser สำหรับ error
- ตรวจสอบ API response

### 2. การแจ้งเตือนไม่อัพเดต
- ตรวจสอบการเชื่อมต่อ API
- ตรวจสอบ CSRF token
- ตรวจสอบ authentication

### 3. UI ไม่แสดงผลถูกต้อง
- ตรวจสอบ CSS classes
- ตรวจสอบ JavaScript console
- ตรวจสอบ HTML structure

## การพัฒนาต่อ

### 1. Real-time Notifications
- ใช้ WebSockets หรือ Server-Sent Events
- ใช้ Laravel Broadcasting

### 2. Push Notifications
- ใช้ Laravel Notifications
- เชื่อมต่อกับ Firebase Cloud Messaging

### 3. Email Notifications
- ใช้ Laravel Mail
- สร้าง email templates

### 4. SMS Notifications
- ใช้ SMS Gateway
- เชื่อมต่อกับ Twilio หรือ Nexmo
