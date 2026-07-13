# คู่มือทีม — LINE แจ้งลูกค้า + ติดตามรถ

อ้างอิง: [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) · [`NGROK.md`](./NGROK.md) · [`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md)

## 1. ตั้งค่า Channel (เว็บหรือ `.env`)

**แนะนำ:** เว็บ → **ตั้งค่าระบบ** → **การแจ้งเตือน** → แท็บ **LINE OA** (มี hint และลิงก์ไป LINE Developers Console)

หรือใส่ใน `.env` แล้วรัน `php artisan notification:import-env`:

```env
LINE_CHANNEL_SECRET=        # Console → Channel → Basic settings → Channel secret
LINE_CHANNEL_ACCESS_TOKEN=   # Console → Channel → Messaging API → Issue (Long-lived)
LINE_NEAR_DISTANCE_KM=3
LINE_WEBHOOK_ENABLED=true
APP_URL=https://your-public-url   # ต้องเป็น HTTPS สำหรับ LINE webhook + ลิงก์ลูกค้า
```

- [LINE Developers Console](https://developers.line.biz/console/)
- [Channel access token (เอกสาร LINE)](https://developers.line.biz/en/docs/basics/channel-access-token/)

## 2. Webhook (ทดสอบ local)

1. รัน ngrok ตาม [`NGROK.md`](./NGROK.md)
2. ใส่ Webhook URL ใน LINE Console: `https://xxxx.ngrok-free.app/api/line/webhook`
3. เปิดใช้งาน Webhook

## 3. ผูกลูกค้ากับโรงพยาบาล

1. เว็บ → แก้ไขโรงพยาบาล → เปิด **แจ้งเตือน LINE**
2. เพิ่มผู้รับ LINE (`line_user_id` จาก U…)
3. ทดสอบ push: `php artisan line:push-test {line_user_id}`

ลูกค้าต้อง **Add Friend** Official Account ก่อนรับข้อความ

## 4. Flow มือถือ (4 สถานะ)

| ลำดับ | ปุ่มในแอป | LINE |
|------|-----------|------|
| 1 | กำลังเดินทางไป รพ. | แจ้งออกเดินทาง + ลิงก์ `/track/{token}` |
| 2 | (อัตโนมัติ) | ใกล้ถึง เมื่อเข้ารัศมี กม. |
| 3 | ถึงแล้ว — เช็คอิน | แจ้งถึงหน้างานแล้ว |
| 3b | ลูกค้ายืนยัน PIN | แจ้งลูกค้ายืนยันแล้ว |
| 4 | เสร็จสิ้น — เช็คเอาท์ | แจ้งจบ + ลิงก์ `/survey/{token}` |

## 5. ตรวจ log

เว็บ → **โรงพยาบาล** → **ประวัติ LINE** (`/line-message-log`)

## 6. ทดสอบลิงก์ลูกค้า

- ติดตาม: `https://{APP_URL}/track/{track_token}`
- ประเมิน: `https://{APP_URL}/survey/{survey_token}` (หลังเช็คเอาท์)
