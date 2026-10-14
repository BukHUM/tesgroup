# Rich Menu — พอร์ทัลลูกค้า LINE OA

คู่มือตั้งค่าใน LINE Official Account Manager (Phase 5.1)

## 1. URL พอร์ทัล

| สภาพแวดล้อม | URL |
|-------------|-----|
| Production | `https://<domain>/portal/login` |
| LIFF (ในแอป LINE) | ใช้ LIFF Endpoint URL ชี้ไป `/portal/login` หรือ LIFF URL จาก Console |

## 2. Rich Menu แนะนำ

| ปุ่ม | การทำงาน |
|------|----------|
| เข้าสู่ระบบ / ดูงาน | เปิด LIFF หรือ URI `https://<domain>/portal/login` |
| ติดตามรถ (งานล่าสุด) | ยังใช้ลิงก์ `/track/{token}` จากข้อความแจ้งเตือน — ไม่แทนที่พอร์ทัล |

## 3. ขั้นตอนใน LINE Console

1. Messaging API → Rich menus → Create
2. กำหนดขนาด 2500×1686 หรือแบบ compact ตามดีไซน์
3. Action ปุ่มหลัก: **Uri** → URL login พอร์ทัล หรือ **LIFF** → `LINE_LIFF_ID`
4. Set as default สำหรับผู้ติดตาม OA

## 4. Deep link ในข้อความแจ้งเตือน (Phase 5.2)

แนบลิงก์พอร์ทัลเป็นทางเลือก ไม่แทน track/survey:

```text
ดูภาพรวมงานเก็บขนทั้งหมด: https://<domain>/portal/login
```

## 5. ตรวจหลัง deploy

- [ ] HTTPS ถูกต้อง (LINE Login callback)
- [ ] `LINE_LIFF_ID` ตรงกับ LIFF app
- [ ] ทดสอบ Rich Menu บน iOS และ Android

อ้างอิง [`PLAN_CUSTOMER_PORTAL_LINE.md`](./PLAN_CUSTOMER_PORTAL_LINE.md) · [`LINE_PDPA.md`](./LINE_PDPA.md)
