# Mobile Settings Section Previews

Preview ภาพหน้าจอแอปบน `/settings/mobile` ช่วยให้ผู้ดูแลเห็นว่าแต่ละกลุ่มการตั้งค่าไปกระทบหน้าจอไหน

## โครงสร้าง

| ส่วน | ที่อยู่ |
|---|---|
| Registry | `config/mobile.php` → `settings_previews` |
| UI | `resources/views/components/settings/section-app-preview.blade.php` |
| Layout | `field-subsection` โหลด preview อัตโนมัติเมื่อมี key ใน config ตาม `id` ของ section |
| รูป | `public/images/mobile-settings/previews/{section-id}.jpg` |

## อัปเดตรูปเมื่อ UI แอปเปลี่ยน

1. รันแอปบน emulator ตาม `docs/ANDROID_EMULATOR_RUN.md`
2. เปิดหน้าจอที่ตรงกับ section (ดูตารางในแผน / ค่า `caption` ใน config)
3. ถ่าย screenshot:

```powershell
adb exec-out screencap -p > public/images/mobile-settings/previews/rules-checkin-gate.png
```

4. ย่อขนาดแล้วแปลงเป็น JPG (~540px กว้าง):

```powershell
php scripts/resize-mobile-settings-previews.php
```

สคริปต์จะแปลงทุก `.png` ในโฟลเดอร์ previews เป็น `.jpg` แล้วลบ `.png`

5. ชื่อไฟล์ต้องตรงกับ `image` ใน `config/mobile.php` (นามสกุล `.jpg`)
6. เคลียร์ config cache ถ้าใช้: `php artisan config:clear`

## Section IDs

`rules-checkin-gate`, `rules-collection`, `rules-start-work`, `rules-end-day`, `rules-departure`, `rules-logging`, `rules-maintenance`, `home-global-menus`, `home-by-role`, `demo-mode`, `demo-bypass`, `demo-banner`

ถ้าไฟล์รูปหาย Component จะแสดง phone-frame placeholder แทน — หน้า settings ไม่พัง

## หมายเหตุ

รูปชุดแรกอาจเป็นภาพประกอบแนวหน้าจอแอป (ไม่ใช่ screencap จาก build ล่าสุด) — แนะนำแทนด้วย `adb screencap` จาก emulator เมื่ออัปเดต UI จริง
