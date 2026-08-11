# Android เก่า + HTTPS handshake failure (WTMS mobile)

## อาการ

บน Android 8.x (และบางเครื่องเก่า) แอปขึ้นข้อความคล้าย:

```text
Handshake error in client
SSLV3_ALERT_HANDSHAKE_FAILURE
HANDSHAKE_FAILURE_ON_CLIENT_HELLO
```

แอปเชื่อม `https://staging.wtms.thaien.co.th/` (หรือ production) ไม่ได้ตั้งแต่ขั้นตอน TLS — ยังไม่ถึง Laravel

## สาเหตุที่พบ (ส.ค. 2026)

1. **ใบรับรอง Let's Encrypt Generation Y**  
   Staging ใช้ intermediate `YR1` ภายใต้ `Root YR` (แล้วค่อย cross-sign ไป `ISRG Root X1`)  
   เครื่อง/สแต็กเก่าบางตัวต่อสายนี้ไม่สำเร็จ

2. **การตั้งค่า SSL ของเว็บเซิร์ฟเวอร์ (nginx / aaPanel)**  
   ถ้าเปิดเฉพาะ cipher ใหม่มาก หรือ TLS 1.3 อย่างเข้มงวด เครื่องเก่าจะถูกปฏิเสธที่ ClientHello  
   ตรวจแล้ว: `wtms.thaien.co.th` (production) handshake ล้มแม้จากเครื่อง desktop ด้วย error เดียวกัน — ควรแก้ SSL production ด่วน

3. **แอป** ใช้ `package:http` / Dart BoringSSL — แก้ cipher ฝั่งแอปไม่ได้โดยตรง ต้องแก้ฝั่งเซิร์ฟเวอร์

## วิธีแก้ที่ต้นทาง (แนะนำ)

### A) aaPanel / nginx — รองรับ TLS 1.2 + cipher ที่ Android 7+ ใช้ได้

ใน site SSL / nginx ให้มีอย่างน้อย:

```nginx
ssl_protocols TLSv1.2 TLSv1.3;
ssl_ciphers ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384:ECDHE-ECDSA-CHACHA20-POLY1305:ECDHE-RSA-CHACHA20-POLY1305;
ssl_prefer_server_ciphers off;
```

และใช้ไฟล์ **fullchain** (ใบรับรอง + intermediate ครบ) ไม่ใช่แค่ leaf

### B) Let's Encrypt — ส่ง full chain ที่ไปถึง ISRG Root X1

หลังออกใบใหม่ ให้แน่ใจว่าเซิร์ฟเวอร์ส่งอย่างน้อย:

`ใบเว็บ → YR1 → Root YR (cross-signed by X1)`

ถ้า ACME client มีตัวเลือก preferred chain ให้เลือกสายที่ลงท้ายที่ **ISRG Root X1**

อ้างอิง: [Let's Encrypt Chains of Trust](https://letsencrypt.org/certificates/)

### C) ตรวจหลังแก้

จากเครื่อง PC:

```bash
# ต้องสำเร็จด้วย TLS 1.2
curl -I --tlsv1.2 --tls-max 1.2 https://staging.wtms.thaien.co.th/
curl -I --tlsv1.2 --tls-max 1.2 https://wtms.thaien.co.th/
```

จากแอปบน Android 8.1: เปิดหน้า login แล้วกดเข้าสู่ระบบ — ไม่ควรเห็น TLS handshake error อีก

## แอปทำอะไรได้บ้าง

- แสดงข้อความภาษาไทยแทน stack SSL ดิบ (ดู `loginFailureMessage`)
- **ไม่** ปิดการตรวจใบรับรองใน release (ไม่ปลอดภัย)
- รองรับ minSdk 24 (Android 7.0+) — ยังต้องให้เซิร์ฟเวอร์รองรับ TLS 1.2 ตามมาตรฐานนี้

## หมายเหตุ production

ณ เวลาที่ตรวจ `https://wtms.thaien.co.th/` handshake ล้มด้วย `SSLV3_ALERT_HANDSHAKE_FAILURE` จาก client ทั่วไป  
แก้ SSL production ก่อนปล่อยแอปที่ชี้ production URL
