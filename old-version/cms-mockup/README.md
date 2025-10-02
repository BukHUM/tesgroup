# TES Group CMS - UI/UX Design

## ภาพรวม
ระบบ CMS (Content Management System) สำหรับ TES Group ที่ออกแบบด้วย Tailwind CSS, FontAwesome icons และฟอนต์ Prompt

## คุณสมบัติหลัก

### 🎨 Design System
- **Framework**: Tailwind CSS
- **Icons**: FontAwesome 6.4.0
- **Typography**: Prompt (Google Fonts)
- **Color Scheme**: Primary Blue (#3b82f6)
- **Responsive**: Mobile-first design

### 🏗️ Layout Components

#### Header
- **Logo & Branding**: TES Group logo และชื่อระบบ
- **Search Bar**: ช่องค้นหาข้อมูล (ซ่อนใน mobile)
- **Notifications**: แจ้งเตือนพร้อม badge
- **User Menu**: เมนูผู้ใช้พร้อม dropdown
- **Sidebar Toggle**: ปุ่มเปิด/ปิด sidebar

#### Sidebar
- **Collapsible**: สามารถย่อ/ขยายได้
- **Navigation Menu**: เมนูหลักพร้อม submenu
- **Icons**: FontAwesome icons สำหรับแต่ละเมนู
- **Active State**: แสดงสถานะเมนูที่เลือก
- **Responsive**: ย่ออัตโนมัติใน mobile

#### Footer
- **Company Info**: ข้อมูลบริษัทและลิขสิทธิ์
- **Quick Links**: ลิงก์สำคัญ
- **System Status**: สถานะระบบออนไลน์/ออฟไลน์

### 📱 Responsive Design
- **Desktop**: Sidebar ขยายเต็มที่ (256px)
- **Tablet**: Sidebar ย่อ (64px)
- **Mobile**: Sidebar ย่อ + ซ่อนข้อความ

### 🎯 UX Features
- **Smooth Animations**: ใช้ CSS transitions
- **Hover Effects**: เอฟเฟกต์เมื่อ hover
- **Loading States**: แสดงสถานะการโหลด
- **Tooltips**: คำอธิบายเมื่อ sidebar ย่อ
- **Keyboard Navigation**: รองรับการใช้งานด้วยคีย์บอร์ด

## โครงสร้างไฟล์

```
cms/
├── index.html              # หน้าหลัก
├── assets/
│   ├── css/
│   │   └── style.css       # Custom styles
│   └── js/
│       └── main.js         # JavaScript functionality
└── README.md               # เอกสารนี้
```

## การใช้งาน

### 1. เปิดไฟล์
เปิด `index.html` ในเบราว์เซอร์เพื่อดูผลลัพธ์

### 2. ฟีเจอร์ที่ใช้งานได้
- **Sidebar Toggle**: คลิกปุ่มเมนูเพื่อย่อ/ขยาย sidebar
- **User Menu**: คลิกที่โปรไฟล์ผู้ใช้เพื่อเปิดเมนู
- **Navigation**: คลิกเมนูต่างๆ เพื่อเปลี่ยนหน้า
- **Search**: พิมพ์ในช่องค้นหา (จำลอง)
- **Notifications**: คลิกไอคอนกระดิ่ง

### 3. Responsive Testing
- ปรับขนาดหน้าต่างเบราว์เซอร์เพื่อดู responsive design
- ใน mobile sidebar จะย่ออัตโนมัติ

## Customization

### สี
แก้ไข CSS variables ใน `style.css`:
```css
:root {
    --primary-500: #3b82f6;  /* สีหลัก */
    --primary-600: #2563eb;  /* สีหลักเข้ม */
}
```

### ฟอนต์
เปลี่ยนฟอนต์ใน `index.html`:
```html
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
```

### เมนู
แก้ไขเมนูใน `index.html` ในส่วน sidebar:
```html
<nav class="flex-1 px-4 py-6 space-y-2">
    <!-- เพิ่มเมนูใหม่ที่นี่ -->
</nav>
```

## Browser Support
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## License
© 2024 TES Group. All rights reserved.

## การพัฒนาต่อ
1. เพิ่มหน้าใหม่ในส่วน main content
2. เชื่อมต่อกับ API backend
3. เพิ่มฟีเจอร์การจัดการเนื้อหา
4. เพิ่มระบบ authentication
5. เพิ่มการจัดการไฟล์และรูปภาพ
