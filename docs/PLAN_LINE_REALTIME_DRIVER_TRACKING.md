# แผนพัฒนา — LINE แจ้งเตือน + ติดตามตำแหน่งลูกค้าบนเว็บ (แผนที่โฮสต์ Server)

**เอกสารวิเคราะห์เต็ม (3 สถานะ รวมสำเร็จ+ประเมิน, ฟิลด์ DB, ฟอร์ม รพ.):** [`LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md`](./LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md)  
**ลำดับก่อน–หลัง + To-Do ลงมือ:** [`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md)

เอกสารนี้ใช้ติดตามงานหลายเฟส: ทำข้อไหนแล้วให้เปลี่ยน `[ ]` เป็น `[x]` ในไฟล์นี้ (หรือใช้ Git commit คู่กับการอัปเดตไฟล์)

**อัปเดตแผน (พ.ค. 2026):** ตกลงสถาปัตยกรรมติดตามตำแหน่งแบบ **ประหยัด** — ไม่ใช้ Google Maps / Mapbox API รายครั้ง; **ไม่แสดงแผนที่ในแอปมือถือ**

**สถานะ 4 ขั้น (มือถือ + LINE):** ดู [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) — กำลังเดินทาง → ใกล้ถึง → ถึง (เช็คอิน) → เสร็จสิ้น (เช็คเอาท์ + LINE ประเมิน ไม่มีลิงก์ติดตาม)

---

## ภาพรวมสถาปัตยกรรม

```mermaid
flowchart TB
  subgraph mobile [แอป Flutter — พนักงาน]
    GPS[GPS บนเครื่อง]
    POST[POST พิกัดทุก 1–2 นาที]
    BTN[ปุ่ม เริ่มเดินทาง / จบขา]
    GPS --> POST
    BTN --> API1[API Laravel]
    POST --> API1
  end

  subgraph server [Server — Laravel + ไฟล์แผนที่]
    DB[(พิกัดล่าสุด + ขา/เที่ยว)]
    TILES[ชุด map tiles / MBTiles]
    API1 --> DB
    API1 --> LINE[LINE Messaging API]
    TRACK[GET /track/token]
    DB --> TRACK
    TILES --> WEB
  end

  subgraph customer [ลูกค้า — เบราว์เซอร์]
    LINE --> LINK[คลิกลิงก์จาก LINE]
    LINK --> WEB[หน้าเว็บติดตาม]
    WEB --> TRACK
    WEB --> POLL[poll พิกัดทุก 15–30 วินาที]
    POLL --> TRACK
  end
```

| ส่วน | ทำอะไร | ไม่ทำอะไร |
|------|--------|-----------|
| **มือถือ** | ส่ง `lat/lng` ทุก **1–2 นาที** ขณะ “กำลังไป รพ.”; กดเริ่มเดินทาง → ยิง LINE ครั้งที่ 1 | **ไม่มีแผนที่ในแอป** ไม่โหลด tiles |
| **Server** | รับพิกัด, คำนวณระยะ, ส่ง LINE, โฮสต์ **tiles**, หน้าเว็บ `/track/{token}` | ไม่พึ่ง Map API แพง |
| **ลูกค้า** | เปิดลิงก์จาก LINE → เห็นแผนที่ + จุดคนขับ (อัปเดตใกล้ realtime) | ไม่ต้องติดตั้งแอป |

**ความถี่ “realtime”**

| ชั้น | ช่วงเวลา | หมายเหตุ |
|------|----------|----------|
| แอป → server | **1–2 นาที** | ลดแบต / ข้อมูล / โหลด |
| หน้าเว็บลูกค้า | **poll 15–30 วินาที** | ไม่จำเป็น WebSocket รอบแรก |
| ความล่าช้าที่ลูกค้าเห็น | สูงสุด ~2 นาที + poll | เพียงพอสำหรับแจ้ง “รถใกล้ถึง รพ.” |

---

## พฤติกรรม LINE + ลิงก์ติดตาม

| ครั้งที่ | เมื่อไหร่ | เนื้อหาโดยสาร (ร่าง) |
|----------|-----------|---------------------|
| **1** | พนักงานกด **กำลังเดินทางไป** โรงพยาบาลถัดไป | แจ้งออกเดินทาง + **ลิงก์ติดตาม** `https://…/track/{token}` |
| **2** | พิกัดล่าสุด **เข้าเกณฑ์ใกล้ รพ.** (เช่น ≤ 3–4 กม.) | แจ้งใกล้ถึง — **ส่งครั้งเดียวต่อขา**; อาจแนบลิงก์เดิมหรือลิงก์เดิม |

**ข้อมูลที่ระบบต้องมี:** พิกัด รพ. ปลายทาง, `line_user_id`, พิกัดล่าสุดจากมือถือ, **token ติดตาม** (สุ่มยาว, ผูกขาเดียว, หมดอายุเมื่อจบขา)

**หน้าเว็บลูกค้า (`/track/{token}`)**

- แผนที่จาก **tiles บน server** (เตรียมจาก OSM / ชุด offline จำกัดพื้นที่)
- Marker ตำแหน่งคนขับจาก API
- แสดง `อัปเดตล่าสุด เมื่อ …`, ชื่อ รพ. ปลายทาง
- Attribution OSM ตามกฎ
- `noindex` — ไม่ให้ search engine index

**ความปลอดภัยลิงก์:** token ยาว, หมดอายุ, ปิดเมื่อจบขา; ยอมรับความเสี่ยง forward ลิงก์ในแชต

---

## แผนที่บน Server (ไม่ใช่บนมือถือ)

| รายการ | แนวทาง |
|--------|--------|
| รูปแบบ | Raster tiles `{z}/{x}/{y}.png` หรือ MBTiles + tile server |
| พื้นที่ | **จำกัด** จังหวัด/เส้นทางที่ใช้จริง — ไม่เก็บทั้งประเทศ zoom สูง |
| เสิร์ฟ | nginx static หรือ route Laravel; production ควรมี cache/CDN |
| ต้นทุน | พื้นที่ดิสก์ + bandwidth — **ไม่มีค่า Map API รายครั้ง** |
| dev | XAMPP/nginx local; tiles วางใต้ `public/tiles/` หรือ path แยก |

**เทคโนโลยีหน้าเว็บ (รอบแรก):** Leaflet (หรือเทียบเท่า) + tiles จากโดเมนเรา — **ไม่ใช้ MapTiler แบบเสียเงินต่อ request** ถ้าไม่จำเป็น

---

## วิธีใช้เช็กลิสต์

| สัญลักษณ์ | ความหมาย |
|-----------|-----------|
| `[ ]` | ยังไม่ทำ / ยังไม่เสร็จ |
| `[x]` | ทำเสร็จแล้ว |

---

## Phase 0 — LINE + `line_user_id` (ทำก่อนทุกอย่าง)

**เป้าหมาย:** Push จาก Laravel ได้ + ผูกลูกค้ากับ OA

- [ ] ยืนยัน LINE OA production + Messaging API channel
- [ ] `LINE_CHANNEL_SECRET`, `LINE_CHANNEL_ACCESS_TOKEN` ใน `.env` — ไม่ commit
- [ ] Webhook HTTPS (dev: ngrok — ดู [`NGROK.md`](./NGROK.md))
- [ ] แผนผูก `line_user_id` (Webhook / LIFF / มือ) — ดู Gate A ใน `LINE_IMPLEMENTATION_TODO.md`
- [ ] Migration ผู้รับ LINE + ทดสอบ push 1 ราย

---

## Phase 1 — ขาเดินทาง + API เริ่มเดินทาง + LINE ครั้งที่ 1

**เป้าหมาย:** รู้จุดถัดไป + ส่ง LINE พร้อม **ลิงก์ติดตาม**

- [ ] Entity / state: **กำลังเดินทางไปปลายทาง** vs จบขา
- [ ] Migration: `next_hospital_id`, `line_departure_sent_at`, **`track_token`** (หรือตารางแยก), `track_expires_at`
- [ ] API พนักงาน: จบจุด + เริ่มเดินทาง → สร้าง token + ส่ง LINE ครั้งที่ 1 (ข้อความ + URL)
- [ ] รพ. มี `latitude`, `longitude` ครบ

---

## Phase 2 — รับพิกัด + ระยะ + LINE ครั้งที่ 2

**เป้าหมาย:** อัปเดตตำแหน่งล่าสุด → ใกล้ รพ. → LINE ครั้งเดียวต่อขา

- [ ] `LINE_NEAR_DISTANCE_KM` + override ต่อ รพ.
- [ ] `POST /api/mobile/transaction/report-location` (มีแล้ว — ขยายให้ผูกขา + interval 1–2 นาที)
- [ ] เก็บ `driver_last_lat/lng`, `driver_location_at` ต่อ transaction/ขา
- [ ] Haversine → เกณฑ์ใกล้ถึง → `line_near_arrival_sent_at`
- [ ] Rate limit รับพิกัด
- [ ] กรณีไม่มี `line_user_id` → log ไม่ crash

---

## Phase 3 — แอป Flutter (พนักงานเท่านั้น)

**เป้าหมาย:** กดเริ่มเดินทาง + ส่งพิกัด — **ไม่มี UI แผนที่**

- [ ] UI: จบจุด → **กำลังเดินทางไป [รพ.]** → API Phase 1
- [ ] ส่งพิกัดทุก **1–2 นาที** เมื่อสถานะกำลังไปปลายทาง
- [x] Android: foreground service (ส่งต่อเมื่อจอปิด / แอปพื้นหลัง ผ่าน geolocator FGS)
- [ ] หยุดส่งเมื่อจบขา
- [ ] แจ้งพนักงานเมื่อ LINE / ลิงก์ลูกค้าส่งไม่ได้

---

## Phase 4 — แผนที่บน Server (tiles)

**เป้าหมาย:** ลูกค้าเปิดเว็บแล้วโหลดแผนที่จาก server เรา

- [ ] ตกลงพื้นที่ครอบคลุม (จังหวัด / bbox)
- [ ] เตรียมชุด tiles (เครื่องมือเช่น Planetiler / ดาวน์โหลด regional extract + generate)
- [ ] วางไฟล์ + route/nginx `GET /tiles/{z}/{x}/{y}.png`
- [ ] Attribution OSM ในหน้าเว็บ
- [ ] ทดสอบโหลด tile จากเบราว์เซอร์มือถือลูกค้า

---

## Phase 5 — หน้าเว็บติดตามลูกค้า

**เป้าหมาย:** ลิงก์จาก LINE → แผนที่ + จุดคนขับ

- [ ] `GET /track/{token}` — หน้า HTML (Blade หรือ SPA เบา)
- [ ] `GET /api/public/track/{token}` — JSON `{ lat, lng, updated_at, hospital_name, status }`
- [ ] Leaflet + tile URL จาก Phase 4 + marker รพ. + marker รถ
- [ ] JavaScript poll ทุก 15–30 วินาที
- [ ] Token หมดอายุ / ขาจบแล้ว → หน้า “การติดตามสิ้นสุดแล้ว”
- [ ] HTTPS บน production (ลิงก์จาก LINE)

---

## Phase 6 — ทดสอบ, PDPA, Go-live

- [ ] E2E: กดเริ่มเดินทาง → LINE + ลิงก์ → เปิดเว็บเห็นแผนที่
- [ ] ส่งพิกัด → จุดบนเว็บขยับ (หลัง poll)
- [ ] เข้าเกณฑ์ → LINE ครั้งที่ 2 ไม่ซ้ำ
- [ ] ลิงก์หมดอายุหลังจบขา
- [ ] PDPA: แจ้งการเก็บพิกัดพนักงาน + ลูกค้าเปิดลิงก์ติดตาม
- [ ] เอกสารทีม + monitor log

---

## Checklist สรุปข้ามเฟส

- [ ] Phase 0 — LINE + `line_user_id`
- [ ] Phase 1 — ขาเดินทาง + LINE 1 + token
- [ ] Phase 2 — พิกัด + LINE 2
- [ ] Phase 3 — แอป Flutter (ไม่มีแผนที่)
- [ ] Phase 4 — tiles บน server
- [ ] Phase 5 — หน้าเว็บ `/track/{token}`
- [ ] Phase 6 — ทดสอบ + PDPA + go-live

---

## สิ่งที่ไม่ทำในแผนนี้

- แผนที่ realtime **ในแอปมือถือ**
- Google Maps SDK / Mapbox แบบคิดเงินรายครั้ง (ยกเว้นทีมเลือกภายหลัง)
- WebSocket รอบแรก (ใช้ poll ก่อน)
- ดาวน์โหลดแผนที่ทั้งก้อนลงมือถือ

---

## ลำดับพัฒนาแนะนำ

1. Phase 0 → 1 → 2 → 3 (LINE + พิกัด + แอป)  
2. Phase 4 → 5 (tiles + หน้าเว็บ) — ทำคู่ขนานได้หลังมี token + API พิกัด  
3. Phase 6  

**ทดสอบเร็ว:** หน้าเว็บ + marker จาก API ก่อน แล้วค่อยต่อ tiles จริง (ใช้ tile ชั่วคราวจาก OSM dev ตามนโยบาย — ไม่ใช้ production)

---

## หมายเหตุสำหรับวันที่กลับมาทำต่อ

1. อัปเดต checkbox ในไฟล์นี้ทุกครั้งที่จบงานย่อย  
2. รายละเอียดลงมือรายวัน → [`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md)  
3. แยก token LINE และ webhook dev/staging/production  
4. แอปมือถือ: [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md), [`ANDROID_EMULATOR_RUN.md`](./ANDROID_EMULATOR_RUN.md)

---

*อัปเดต: พ.ค. 2026 — LINE 2 ครั้ง + ลิงก์เว็บติดตาม + แผนที่โฮสต์ server — ไม่มีแผนที่บนมือถือ*
