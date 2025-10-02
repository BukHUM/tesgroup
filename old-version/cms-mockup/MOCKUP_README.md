# TES Group CMS - Mockup System

## ภาพรวม
ระบบ CMS Mockup สำหรับ TES Group ที่ออกแบบตามโครงสร้างของเว็บเก่า โดยใช้ Tailwind CSS, FontAwesome icons และฟอนต์ Prompt

## หน้าต่างๆ ที่สร้างขึ้น

### 🏠 หน้าหลัก
- **index.html** - หน้าแดชบอร์ดหลักพร้อมสถิติและข้อมูลภาพรวม

### 👥 จัดการผู้ใช้
- **pages/users.html** - จัดการข้อมูลผู้ใช้งานในระบบ
  - แสดงรายการผู้ใช้ทั้งหมด
  - สถิติผู้ใช้ออนไลน์, ผู้ใช้ใหม่, ผู้ใช้ที่ถูกระงับ
  - ตารางแสดงข้อมูลผู้ใช้พร้อมการดำเนินการ

### 🏥 โรงพยาบาล
- **pages/hospitals.html** - จัดการข้อมูลโรงพยาบาลที่เข้าร่วมโครงการ
  - แสดงข้อมูลโรงพยาบาลในรูปแบบ Card และ Table
  - สถิติโรงพยาบาลทั้งหมด, ที่ใช้งาน, ใหม่, ที่ระงับ
  - ข้อมูลติดต่อและสถานะของแต่ละโรงพยาบาล

### 🏭 โรงกำจัดมูลฝอย
- **pages/factories.html** - จัดการข้อมูลโรงกำจัดมูลฝอย
  - แสดงข้อมูลโรงกำจัดมูลฝอยพร้อมความจุ
  - สถิติโรงทั้งหมด, ที่ใช้งาน, กำลังดำเนินการ, หยุดดำเนินการ
  - ข้อมูลผู้จัดการและสถานะการดำเนินงาน

### 🗑️ ประเภทมูลฝอย
- **pages/waste-types.html** - จัดการประเภทมูลฝอยในระบบ
  - แสดงประเภทมูลฝอยต่างๆ พร้อมรายละเอียด
  - สถิติประเภทมูลฝอยทั้งหมด, อันตราย, ทั่วไป, รีไซเคิล
  - ข้อมูลน้ำหนักเฉลี่ย, อุณหภูมิเก็บ, ระดับความอันตราย

### 📋 บันทึกรายการ
- **pages/transactions.html** - จัดการรายการขนส่งและเก็บรวบรวมมูลฝอย
  - แสดงรายการขนส่งมูลฝอยทั้งหมด
  - สถิติรายการทั้งหมด, รอการดำเนินการ, กำลังดำเนินการ, เสร็จสิ้น
  - ระบบกรองตามสถานะและข้อมูลรายละเอียด

### 📱 QR Code
- **pages/qr-codes.html** - สร้างและจัดการ QR Code สำหรับติดตามมูลฝอย
  - เครื่องมือสร้าง QR Code ใหม่
  - เครื่องมือสแกน QR Code
  - รายการ QR Code ทั้งหมดพร้อมสถานะ

### 📊 รายงาน
- **pages/reports.html** - รายงานและสถิติการดำเนินงาน
  - รายงานประจำวัน (การขนส่ง, น้ำหนัก, โรงพยาบาล)
  - รายงานประจำเดือน (สถิติ, ประเภทมูลฝอย, ประสิทธิภาพ)
  - รายงานล่าสุดพร้อมการดาวน์โหลด

## คุณสมบัติหลัก

### 🎨 Design System
- **Framework**: Tailwind CSS
- **Icons**: FontAwesome 6.4.0
- **Typography**: Prompt (Google Fonts)
- **Color Scheme**: Primary Blue (#3b82f6)
- **Responsive**: Mobile-first design

### 🏗️ Layout Components
- **Header**: Logo, Search, Notifications, User Menu
- **Sidebar**: Collapsible navigation menu
- **Footer**: Company info, links, system status
- **Main Content**: Dynamic content area

### 📱 Responsive Features
- **Desktop**: Full sidebar (256px)
- **Tablet**: Collapsed sidebar (64px)
- **Mobile**: Collapsed sidebar + hidden text

### 🎯 UX Features
- **Smooth Animations**: CSS transitions
- **Hover Effects**: Interactive elements
- **Loading States**: Visual feedback
- **Tooltips**: Helpful information
- **Keyboard Navigation**: Accessibility support

## โครงสร้างไฟล์

```
cms/
├── index.html                    # หน้าหลัก
├── pages/                        # หน้าต่างๆ
│   ├── users.html               # จัดการผู้ใช้
│   ├── hospitals.html           # โรงพยาบาล
│   ├── factories.html           # โรงกำจัดมูลฝอย
│   ├── waste-types.html         # ประเภทมูลฝอย
│   ├── transactions.html        # บันทึกรายการ
│   ├── qr-codes.html           # QR Code
│   └── reports.html            # รายงาน
├── assets/
│   ├── css/
│   │   └── style.css           # Custom styles
│   └── js/
│       └── main.js             # JavaScript functionality
├── README.md                    # เอกสารหลัก
└── MOCKUP_README.md            # เอกสารนี้
```

## การใช้งาน

### 1. เปิดระบบ
เปิด `index.html` ในเบราว์เซอร์เพื่อเข้าสู่ระบบ

### 2. นำทาง
- คลิกเมนูใน sidebar เพื่อเปลี่ยนหน้า
- ใช้ปุ่ม toggle เพื่อย่อ/ขยาย sidebar
- คลิกที่โปรไฟล์ผู้ใช้เพื่อเปิดเมนู

### 3. ฟีเจอร์ที่ใช้งานได้
- **Sidebar Toggle**: ย่อ/ขยาย sidebar
- **User Menu**: เมนูผู้ใช้
- **Search**: ช่องค้นหา (จำลอง)
- **Notifications**: ระบบแจ้งเตือน
- **Responsive**: ปรับขนาดหน้าจอ

## การพัฒนาต่อ

### Phase 1: Backend Integration
1. เชื่อมต่อกับ API backend
2. เพิ่มระบบ authentication
3. เพิ่มการจัดการข้อมูลจริง

### Phase 2: Advanced Features
1. เพิ่มระบบการจัดการไฟล์
2. เพิ่มระบบการแจ้งเตือนแบบ real-time
3. เพิ่มระบบการสำรองข้อมูล

### Phase 3: Mobile App
1. สร้าง mobile app version
2. เพิ่ม offline functionality
3. เพิ่ม push notifications

## Browser Support
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## License
© 2024 TES Group. All rights reserved.

## การสนับสนุน
สำหรับคำถามหรือการสนับสนุน กรุณาติดต่อทีมพัฒนา TES Group
