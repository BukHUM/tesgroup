# Google Places สำหรับค้นหาพิกัดโรงพยาบาล

ระบบใช้ **แผน 2**: แผนที่แสดงผลด้วย **OpenStreetMap (Leaflet)** ฟรี — ค้นหาชื่อสถานที่ด้วย **Google Places API (New)** เมื่อตั้งค่า API key แล้ว

ถ้าไม่ใส่ `GOOGLE_MAPS_API_KEY` ระบบจะค้นหาด้วย OpenStreetMap (Nominatim) แบบเดิม

## ขั้นตอนตั้งค่า Google Cloud

1. สร้างโปรเจกต์ที่ [Google Cloud Console](https://console.cloud.google.com/)
2. เปิด **Billing** (จำเป็นแม้ใช้เครดิตฟรี ~$200/เดือน)
3. เปิด API อย่างน้อยหนึ่งรายการ (แนะนำเปิดทั้งคู่):
   - **Places API** (แบบเดิม / Text Search) — ระบบใช้ตัวนี้เป็นหลักถ้า Places API (New) ยังไม่เปิด
   - **Places API (New)** — ใช้ก่อนถ้าเปิดแล้ว (ไม่บังคับ)
4. สร้าง **API key** → จำกัดสิทธิ์:
   - Application restrictions: HTTP referrers (โดเมนเว็บ) สำหรับ key ฝั่ง browser ถ้ามี
   - สำหรับ key ฝั่ง server (Laravel): IP ของเซิร์ฟเวอร์ หรือไม่จำกัดแอปแต่จำกัด API เป็น **Places API** และ/หรือ **Places API (New)** เท่านั้น
5. ใส่ใน `.env`:

```env
GOOGLE_MAPS_API_KEY=AIza...
GOOGLE_MAPS_LANGUAGE=th
GOOGLE_MAPS_REGION=TH
```

6. รัน `php artisan config:clear` (หรือ restart queue/web server)

## ค่าใช้จ่ายโดยประมาณ

- เรียก **Text Search (Places API New)** ต่อการค้นหา 1 ครั้ง
- ใช้งานภายใน TES (เพิ่ม/แก้โรงพยาบาลไม่บ่อย) มักอยู่ในเครดิตฟรีรายเดือน
- ตั้ง **budget alert** ใน Google Cloud แนะนำ

ดูราคาล่าสุด: https://mapsplatform.google.com/pricing/

## การทำงานในระบบ

| ส่วน | เทคโนโลยี |
|------|-----------|
| แผนที่ใน modal | Leaflet + OpenStreetMap |
| ค้นหาสถานที่ | Google Places API (New) → **Places API แบบเดิม (Text Search)** → OSM |
| วางลิงก์ Google Maps | แปลงพิกัดจาก URL (ไม่ใช้ Places) |

### ค้นหาไม่เจอ แต่ Google Maps เว็บเจอ

มักเป็นเพราะเปิดแค่ **Places API** แบบเดิม แต่ระบบเคยเรียกแค่ **Places API (New)** — ตอนนี้รองรับทั้งสองแบบแล้ว รีเฟรชหน้าแล้วลองใหม่

ถ้ายังไม่ได้: ตรวจว่า key จำกัด API ไม่ได้บล็อก `places.googleapis.com` หรือ Text Search และเปิด Billing แล้ว

Endpoint: `GET /hospitals/geocode/search?q=...`

## ความสัมพันธ์กับระบุภูมิภาค

พิกัดที่บันทึกจากฟอร์มหรือสคริปต์ **เติมพิกัด** เก็บใน `tb_hospital.latitude` / `longitude`

สคริปต์ **ระบุภูมิภาค** อ่านคอลัมน์นั้น (ถ้าชื่อไม่มีจังหวัด) แล้วแมปเขตจังหวัดจากไฟล์ offline — ดู [`HOSPITAL_REGION_ASSIGNMENT.md`](./HOSPITAL_REGION_ASSIGNMENT.md)
