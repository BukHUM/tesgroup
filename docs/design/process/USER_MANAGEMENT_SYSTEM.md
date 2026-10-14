# 👥 ระบบจัดการผู้ใช้งาน TES Group

## 🎯 **ภาพรวมระบบ**

ระบบจัดการผู้ใช้งานที่สมบูรณ์พร้อม CRUD operations และ role-based access control

## 📁 **ไฟล์ที่สร้าง/แก้ไข**

### 🎮 **Controller**
- `app/Http/Controllers/UserController.php` - Controller หลักสำหรับจัดการผู้ใช้งาน

### 🛣️ **Routes**
- `routes/web.php` - เพิ่ม resource routes และ middleware

### 🎨 **Views**
- `resources/views/users/index.blade.php` - หน้าแสดงรายชื่อผู้ใช้งาน
- `resources/views/users/create.blade.php` - หน้าเพิ่มผู้ใช้งานใหม่
- `resources/views/users/show.blade.php` - หน้าแสดงข้อมูลผู้ใช้งาน
- `resources/views/users/edit.blade.php` - หน้าแก้ไขข้อมูลผู้ใช้งาน

### 🔧 **Layout**
- `resources/views/layouts/app.blade.php` - เพิ่ม CSRF token meta tag

## 🚀 **ฟีเจอร์ที่พร้อมใช้งาน**

### 📋 **หน้า Users Index (`/users`)**
- แสดงรายชื่อผู้ใช้งานทั้งหมด
- สถิติผู้ใช้งาน (ทั้งหมด, ออนไลน์, ใหม่, ระงับ)
- ระบบค้นหาและกรองข้อมูล
- ปุ่มจัดการ: ดู, แก้ไข, ระงับ/เปิดใช้งาน, ลบ

### ➕ **หน้าเพิ่มผู้ใช้งาน (`/users/create`)**
- ฟอร์มเพิ่มผู้ใช้งานใหม่
- ข้อมูล: ชื่อ, อีเมล, โทรศัพท์, แผนก, รหัสผ่าน, บทบาท
- ระบบ validation
- เลือกบทบาทจาก dropdown

### 👁️ **หน้าแสดงข้อมูล (`/users/{id}`)**
- แสดงข้อมูลผู้ใช้งานแบบละเอียด
- แสดงบทบาทและสิทธิ์
- ประวัติการใช้งาน (placeholder)
- ปุ่มจัดการ: แก้ไข, ระงับ/เปิดใช้งาน, ลบ

### ✏️ **หน้าแก้ไขข้อมูล (`/users/{id}/edit`)**
- ฟอร์มแก้ไขข้อมูลผู้ใช้งาน
- แสดงข้อมูลปัจจุบัน
- ระบบ validation
- เปลี่ยนรหัสผ่าน (optional)

### 📱 **มือถือ / ล็อกอินแอป (planned — ยังไม่ implement)**

> Requirement ล็อกแล้ว: [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](../docs/MOBILE_IMEI_LOGIN_REQUIREMENTS.md)  
> อยู่ภายใต้เมนู **ผู้ใช้และสิทธิ์** → **พนักงาน** (`/users`)

| ฟิลด์ | คำอธิบาย |
|-------|----------|
| **IMEI มือถือ** (`mobile_device_id`) | รหัส IMEI (Android) หรือรหัสเครื่องที่ admin ลงทะเบียน (iOS) — หนึ่งค่าต่อ user, unique ทั้งระบบ |
| **ช่องทางล็อกอินแอป** (`mobile_login_mode`) | `imei` = IMEI เท่านั้น · `username` = ชื่อผู้ใช้+รหัสผ่านเท่านั้น · `both` = ได้ทั้งสอง (ค่าเริ่มต้นแนะนำ) |
| **หมายเหตุเครื่อง** (optional) | ช่วย admin จำรุ่น/รถที่ใช้เครื่อง |

หน้า **show** จะแสดง IMEI (mask) และปุ่ม **ล้างการผูก IMEI** เมื่อมือถือหายหรือเปลี่ยนเครื่อง

## 🔐 **ระบบ Authentication & Authorization**

### 🛡️ **Middleware**
- `auth` middleware ป้องกันการเข้าถึงโดยไม่ได้รับอนุญาต

### 🎭 **Role System**
- 5 บทบาท: Admin, Manager, Hospital Staff, Factory Staff, Driver
- Many-to-Many relationship ระหว่าง Users และ Roles
- แสดงบทบาทด้วยสีที่แตกต่างกัน

## 🎨 **UI/UX Features**

### 🎯 **Design System**
- Tailwind CSS styling
- Responsive design
- Icon integration (Font Awesome)
- Color-coded role badges

### 🔔 **Interactive Elements**
- SweetAlert2 สำหรับ confirmations
- AJAX สำหรับ toggle status
- Form validation
- Loading states

### 📱 **Responsive Layout**
- Mobile-first design
- Grid layouts สำหรับ desktop
- Collapsible elements สำหรับ mobile

## 🛠️ **Technical Features**

### 🔄 **CRUD Operations**
- **Create**: เพิ่มผู้ใช้งานใหม่
- **Read**: แสดงรายชื่อและข้อมูลผู้ใช้งาน
- **Update**: แก้ไขข้อมูลผู้ใช้งาน
- **Delete**: ลบผู้ใช้งาน

### 🔗 **API Endpoints**
- `GET /users` - แสดงรายชื่อ
- `GET /users/create` - ฟอร์มเพิ่มใหม่
- `POST /users` - บันทึกข้อมูลใหม่
- `GET /users/{id}` - แสดงข้อมูล
- `GET /users/{id}/edit` - ฟอร์มแก้ไข
- `PUT /users/{id}` - อัปเดตข้อมูล
- `DELETE /users/{id}` - ลบข้อมูล
- `POST /users/{id}/toggle-status` - เปลี่ยนสถานะ

### 🛡️ **Security**
- CSRF protection
- Password hashing
- Input validation
- SQL injection prevention

## 📊 **ข้อมูลที่แสดง**

### 👤 **User Information**
- ชื่อ-นามสกุล
- อีเมล
- เบอร์โทรศัพท์
- แผนก/หน่วยงาน
- สถานะการใช้งาน
- วันที่สร้าง/อัปเดต

### 🎭 **Role Information**
- ชื่อบทบาท (ไทย)
- คำอธิบายสิทธิ์
- สีประจำบทบาท

## 🎯 **การใช้งาน**

### 🔑 **เข้าสู่ระบบ**
1. ไปที่หน้า login
2. ใช้ข้อมูลจาก `USER_ACCOUNTS.md`
3. เข้าสู่ระบบด้วยบัญชีใดก็ได้

### 👥 **จัดการผู้ใช้งาน**
1. ไปที่หน้า Users (`/users`)
2. ดูรายชื่อผู้ใช้งานทั้งหมด
3. ใช้ปุ่มต่างๆ เพื่อจัดการ:
   - **ดู**: ดูข้อมูลละเอียด
   - **แก้ไข**: แก้ไขข้อมูล
   - **ระงับ/เปิดใช้งาน**: เปลี่ยนสถานะ
   - **ลบ**: ลบบัญชี

### ➕ **เพิ่มผู้ใช้งานใหม่**
1. คลิกปุ่ม "เพิ่มผู้ใช้"
2. กรอกข้อมูลในฟอร์ม
3. เลือกบทบาท
4. บันทึกข้อมูล

## 🚨 **ข้อควรระวัง**

- การลบผู้ใช้งานไม่สามารถย้อนกลับได้
- การเปลี่ยนรหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร
- อีเมลต้องไม่ซ้ำกับผู้ใช้งานอื่น
- บทบาทต้องเลือกอย่างน้อย 1 บทบาท

## 🔮 **การพัฒนาต่อ**

- **ล็อกอินแอปด้วย IMEI** — ตั้งค่า IMEI และโหมด login จากหน้าพนักงาน (ดู [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](../docs/MOBILE_IMEI_LOGIN_REQUIREMENTS.md))
- เพิ่มระบบ permissions แบบละเอียด
- เพิ่มประวัติการใช้งานจริง
- เพิ่มระบบ notification
- เพิ่มการ export ข้อมูล
- เพิ่มระบบ audit log

---
*สร้างเมื่อ: {{ date('Y-m-d H:i:s') }}*
*ระบบ: TES Group Waste Management System*
