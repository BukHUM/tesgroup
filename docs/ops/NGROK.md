# ngrok สำหรับทดสอบ LINE Webhook (local)

## เริ่ม tunnel

```powershell
ngrok http --host-header=tesgroup.local tesgroup.local:80
```

คัดลอก URL แบบ `https://pricilla-unvitiating-unparenthetically.ngrok-free.dev`

## ตั้งค่า LINE Messaging API

| รายการ | ค่า |
|--------|-----|
| **Webhook URL** | `https://pricilla-unvitiating-unparenthetically.ngrok-free.dev/api/line/webhook` |
| **Use webhook** | เปิด (ON) |
| **Verify** | กดแล้วต้อง Success |

ตรวจสอบว่า URL ลงท้าย **`/api/line/webhook`** — ไม่ใช่ `webhc` หรือขาด `/api`

## `.env` ที่ต้องตรง

```env
LINE_CHANNEL_SECRET=   # คัดลอกจาก LINE Console → Channel secret
LINE_CHANNEL_ACCESS_TOKEN=
LINE_WEBHOOK_ENABLED=true
```

`LINE_CHANNEL_SECRET` ต้องตรงกับ Channel ที่ผูก OA เดียวกับที่ทดสอบ

## ทดสอบว่า Webhook ถึงเซิร์ฟเวอร์

1. Add Friend OA + ส่งข้อความ "สวัสดี"
2. ดู `storage/logs/laravel.log` ควรมี `LINE webhook received`
3. รีเฟรชหน้าแก้ไขโรงพยาบาล → รายการ **รอผูก** แสดง **ชื่อใน LINE** + รูปโปรไฟล์ + `U...` (ดึงจาก LINE Profile API อัตโนมัติ)

หรือตรวจ DB:

```powershell
php artisan tinker --execute="echo App\Models\LinePendingLink::count();"
```

## แก้ปัญหาที่พบบ่อย

| อาการ | แก้ |
|--------|-----|
| Verify ไม่ผ่าน | URL ผิด / ngrok ไม่รัน / secret ไม่ตรง |
| ทักแล้วไม่เห็นรายการรอผูก | แก้ URL เป็น `…/api/line/webhook` + รีเฟรชหน้า |
| `Invalid signature` ใน log | อัปเดต `LINE_CHANNEL_SECRET` ใน `.env` แล้ว `php artisan config:clear` |
| local ชั่วคราว | `LINE_WEBHOOK_SKIP_SIGNATURE_VERIFY=true` (เฉพาะ dev, ห้าม production) |
