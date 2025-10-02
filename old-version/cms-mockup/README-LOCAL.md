# TES Group CMS - Local Tailwind CSS Setup

## ภาพรวม
คู่มือการติดตั้งและใช้งาน Tailwind CSS แบบ local สำหรับระบบ CMS ของ TES Group

## การติดตั้ง

### 1. ติดตั้ง Dependencies
```bash
npm install -D tailwindcss
```

### 2. สร้าง Configuration
```bash
npx tailwindcss init
```

### 3. Build CSS
```bash
npm run build
```

## โครงสร้างไฟล์

```
cms/
├── src/
│   └── input.css          # Source CSS file
├── assets/
│   └── css/
│       └── tailwind.css   # Compiled CSS file
├── tailwind.config.js     # Tailwind configuration
├── package.json           # NPM configuration
└── *.html                 # HTML files
```

## การใช้งาน

### Development Mode
```bash
npm run dev
```
- Watch mode สำหรับ development
- CSS จะ rebuild อัตโนมัติเมื่อมีการเปลี่ยนแปลง

### Production Build
```bash
npm run build
```
- Build CSS แบบ minified สำหรับ production

## การอัพเดท HTML

เปลี่ยนจาก:
```html
<script src="https://cdn.tailwindcss.com"></script>
```

เป็น:
```html
<link rel="stylesheet" href="./assets/css/tailwind.css">
```

## ข้อดีของการใช้ Local Tailwind

1. **Performance** - โหลดเร็วขึ้น ไม่ต้องพึ่ง CDN
2. **Customization** - สามารถปรับแต่งได้เต็มที่
3. **Offline** - ใช้งานได้โดยไม่ต้องเชื่อมต่ออินเทอร์เน็ต
4. **Security** - ไม่ต้องพึ่ง external CDN
5. **Build Process** - สามารถ optimize และ minify ได้

## Scripts ที่มี

- `npm run dev` - Development mode with watch
- `npm run build` - Production build
- `npm run build-css` - Build CSS with watch

## การปรับแต่ง

แก้ไขไฟล์ `tailwind.config.js` เพื่อปรับแต่ง:
- Colors
- Fonts
- Spacing
- Breakpoints
- และอื่นๆ

## ตัวอย่างการใช้งาน

ดูไฟล์ `example-local.html` เพื่อดูตัวอย่างการใช้งาน Local Tailwind CSS
