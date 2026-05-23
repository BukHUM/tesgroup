# สร้างแผนที่ Tile บน Server เอง (TES — หน้า `/track`)

> **Production แยกเครื่อง (TileServer GL + OSRM บน Docker/aaPanel):** ดู [`TRACK_MAP_SERVICES_INSTALL.md`](./TRACK_MAP_SERVICES_INSTALL.md)

เอกสารนี้สรุปขั้นตอนจาก **ศูนย์** ถึงเปิดใช้ `TRACK_USE_LOCAL_TILES=true`  
โค้ด Laravel **พร้อมแล้ว** — สิ่งที่ยังต้องทำคือ **สร้างไฟล์ PNG** แล้ววางใน `public/tiles/`

---

## สถานะในโปรเจกต์

| รายการ | สถานะ |
|--------|--------|
| Route `GET /tiles/{z}/{x}/{y}.png` | ทำแล้ว |
| `MapTileController` + fallback `_missing.png` | ทำแล้ว |
| หน้า `/track` สลับ URL เมื่อ `TRACK_USE_LOCAL_TILES=true` | ทำแล้ว |
| **`php artisan track:generate-tiles`** | สร้างไฟล์ใน `public/tiles/` ให้ |
| **`php artisan track:tiles-status`** | ตรวจว่าพร้อมใช้ local หรือยัง |

---

## คำสั่งเดียว (แนะนำ)

```bash
# 1) สร้าง tiles (มี Docker → OSM จริง | ไม่มี Docker → demo ชั่วคราว)
php artisan track:generate-tiles

# 2) ตรวจสอบ
php artisan track:tiles-status

# 3) .env
TRACK_USE_LOCAL_TILES=true
php artisan config:clear
```

| โหมด | คำสั่ง | ผลลัพธ์ |
|------|--------|----------|
| **วางในโปรเจกต์** | วาง zip/โฟลเดอร์ใน `storage/tiles-import/` แล้ว `php artisan track:install-tiles` | **ไม่ใช้ Docker** |
| **วางในโปรเจกต์ (ตรง)** | copy ไป `public/tiles/{z}/{x}/{y}.png` เลย | ไม่ต้องรันคำสั่ง |
| **OSM จริง (อัตโนมัติ)** | `php artisan track:generate-tiles --docker` | Docker แปลง `.osm.pbf` → PNG ให้ |
| **ทดสอบเร็ว** | `php artisan track:generate-tiles --demo` | พื้นหลัง demo (ไม่ใช่ถนนจริง) |

---

## ทำไมไม่ “ดาวน์โหลดแผนที่จาก OSM มาวางเลย”?

| สิ่งที่โหลดได้ | คืออะไร | วางใน `public/tiles/` ได้เลย? |
|----------------|---------|-------------------------------|
| `thailand-latest.osm.pbf` (Geofabrik) | **ข้อมูลดิบ** ถนน/อาคาร (ยังไม่ใช่รูปแผนที่) | ไม่ได้ — ต้อง **เรนเดอร์** เป็น PNG ก่อน |
| `tile.openstreetmap.org/...png` | รูป tile สำเร็จรูป | **ห้าม** bulk download ไปโฮสต์เอง (นโยบาย OSM) |
| โฟลเดอร์ `{z}/{x}/{y}.png` จาก MobAC / Tilemaker | รูป tile พร้อมใช้ | **ได้** → ใช้ `track:install-tiles` |

**Docker ไม่ใช่ข้อบังคับ** — เป็นแค่เครื่องมือ **แปลง `.osm.pbf` → PNG อัตโนมัติ** บนเครื่องที่ไม่มีโปรแกรมเรนเดอร์ติดตั้งอยู่แล้ว

### Export แผนที่ถนนจริงด้วย MobAC (ทีละขั้น — Windows)

**ดาวน์โหลดโปรแกรม:** https://mobac.sourceforge.io/ → ติดตั้ง `Mobile Atlas Creator` (ต้องมี **Java** บนเครื่อง)

#### 1) สร้างแผนที่ใหม่ — เลือก Format อะไร?

หน้าต่าง **Settings for new Atlas** → เลือกแบบนี้:

| เลือก | ใช้กับ TES ได้? |
|--------|------------------|
| **OsmAnd tile storage** | **ใช่ (แนะนำ)** — ได้โฟลเดอร์ `{z}/{x}/{y}.png` |
| Osmdroid ZIP | ได้ — เป็น .zip วางใน `storage/tiles-import/` แล้ว `track:install-tiles` |
| OsmAnd SQLite / Osmdroid SQLite | **ไม่เหมาะ** — เป็นไฟล์ฐานข้อมูล ไม่ใช่โฟลเดอร์ PNG |
| OruxMaps / OziExplorer / Paper Atlas PDF | **ไม่ใช้** — รูปแบบคนละแบบ |

1. เลือก **OsmAnd tile storage** → กด **OK**
2. ตั้งชื่อ Atlas เช่น `TES-Bangkok` (แทน Unnamed atlas)

#### 2) เลือกแหล่งแผนที่ (Tile source) — **ไม่มีรายการ “ไทย”**

MobAC **ไม่แยกประเทศ** ในรายการ — ใช้แผนที่โลกที่ครอบคลุมไทยได้ เช่น **OpenStreetMap**

> ถ้าเลือก `nztopomaps.com` / แผนที่ประเทศอื่น แล้วเห็นกากบาท **404** = แหล่งนั้นไม่มี tile บริเวณไทยหรือเซิร์ฟเวอร์ปิด

**วิธีเปลี่ยนเป็น OSM (ตาม UI MobAC รุ่นใหม่):**

1. แผงซ้ายบน **Map Source** — เลื่อนรายการหาชื่อขึ้นต้นด้วย **Open** เช่น:
   - **OpenStreetMap Mapnik** (แนะนำ)
   - OpenStreetMap DE / France / …
2. ถ้าไม่เจอในลิสต์:
   - เมนู **Maps** → **Add new map** / **More maps** → เลือก OpenStreetMap  
   - หรือคลิกขวาที่รายการ Map Source → **Add custom map** แล้วเลือก preset OSM
3. คลิกชื่อ **OpenStreetMap Mapnik** ในรายการ → แผนที่กลางจอต้องเป็น **ถนน/เมือง** ไม่ใช่กากบาท 404
4. **เลื่อนแผนที่ไปประเทศไทย** (เมนู Search / ป้อนพิกัด หรือลากแผนที่ไปกรุงเทพ):
   - ลองพิกัดประมาณ **13.75, 100.50** (กทม.)
   - ซูมให้เห็นเมืองชัด (zoom 10+ บนแผนที่กลาง)

#### 3) เลือกพื้นที่ (กรอบ)

1. ซูมไปพื้นที่ที่รถ TES วิ่งจริง (เช่น กทม.+ปริมณฑล)
2. ใช้เครื่องมือ **Selection** / ลากกรอบสี่เหลี่ยมครอบพื้นที่  
   - **อย่าเลือกทั้งประเทศ** — ไฟล์จะใหญ่มากและ export นานมาก
   - เริ่มจาก **กรุงเทพ + จังหวัดใกล้เคียง** ก่อน

#### 4) ตั้งระดับ Zoom

ในแผง **Zoom Levels** (มุมซ้ายล่าง) **ติ๊กถูก** ช่วงที่จะ export เช่น:

- ติ๊ก **10, 11, 12, 13, 14** (อย่างน้อย 10–14)
- ถ้าไม่ติ๊กเลย → export แล้วได้โฟลเดอร์ว่าง

ในรายการชั้นแผนที่ของ Atlas ตั้ง **Zoom Levels** ประมาณ:

| Zoom | ใช้ทำอะไร |
|------|-----------|
| 10–12 | ภาพรวม |
| 13–14 | หน้าติดตามลูกค้า (สำคัญ) |
| 15+ | ไม่จำเป็นรอบแรก (ไฟล์เพิ่มมาก) |

ให้ตรงกับ `.env`: `TRACK_TILES_ZOOM_MIN=10`, `TRACK_TILES_ZOOM_MAX=14`

#### 5) Export เป็นโฟลเดอร์ (สำคัญ)

1. เมนู **Atlas** → **Export Atlas** (หรือ Export Map)
2. เลือกรูปแบบประมาณ:
   - **Folder of tiles** / **Tile storage format: Folder** / **MBTiles** แล้วแต่เวอร์ชัน  
   - เป้าหมาย: ได้โครง **`{z}/{x}/{y}.png`**
3. ถ้ามีตัวเลือก **PNG** / **256×256** → เลือก PNG
4. เลือกโฟลเดอร์ปลายทางชั่วคราว เช่น `D:\mobac-export\tes-bkk`
5. กด Export — **รอจนเสร็จ** (อาจใช้เวลานาน ขึ้นกับพื้นที่และ zoom)

ตรวจหลัง export ว่ามีไฟล์แบบนี้:

```text
D:\mobac-export\tes-bkk\13\4000\2500.png
```

ถ้าได้แค่ไฟล์ `.mbtiles` เดียว → ใช้ [mb-util](https://github.com/mapbox/mbutil) แตกเป็นโฟลเดอร์ หรือ export ใหม่เป็น Folder

#### 6) ย้ายเข้าโปรเจกต์ Laravel

**วิธี A — ผ่านคำสั่ง (แนะนำ)**

```text
คัดลอกทุกอย่างใน D:\mobac-export\tes-bkk\
  → วางใน  C:\xampp\htdocs\tesgroup\storage\tiles-import\
     (ต้องเห็นโฟลเดอร์ 10, 11, 12, 13, 14 อยู่ใต้ tiles-import)
```

```bash
cd C:\xampp\htdocs\tesgroup
php artisan track:install-tiles
php artisan track:tiles-status
```

**วิธี B — วางตรงปลายทาง**

```text
คัดลอก → C:\xampp\htdocs\tesgroup\public\tiles\
```

จากนั้นใน `.env`:

```env
TRACK_USE_LOCAL_TILES=true
```

```bash
php artisan config:clear
```

#### 7) ทดสอบ

เปิดเบราว์เซอร์ (แทน z/x/y ด้วยเลขที่มีจริงในโฟลเดอร์):

`http://tesgroup.local/tiles/13/xxxx/yyyy.png` → ต้องเห็นรูปถนน

แล้วเปิด `/track/{token}` จาก LINE

---

### แนวทางไม่ใช้ Docker (สรุปสั้น)

1. ติดตั้ง [MobAC](https://mobac.sourceforge.io/) บน PC  
2. เลือกพื้นที่ + zoom 10–14 → Export เป็น **Folder** (ได้ `{z}/{x}/{y}.png`)  
3. วางในโปรเจกต์ Laravel (แนะนำ):

```text
tesgroup/storage/tiles-import/     ← วาง zip หรือโฟลเดอร์ {z}/{x}/{y}.png
tesgroup/public/tiles/             ← ปลายทางที่หน้า /track โหลด (คำสั่งจะ copy มาที่นี่)
```

```bash
php artisan track:install-tiles
```

หรือวางตรง `public/tiles/` เลย — ไม่ต้องรันคำสั่ง

(ถ้าไฟล์อยู่นอกโปรเจกต์ ยังใส่ path ได้: `php artisan track:install-tiles "D:\exported-tiles"`)

---

## ภาพรวม (3 ขั้นใหญ่)

```mermaid
flowchart LR
  A[1. กำหนดพื้นที่ bbox] --> B[2. สร้างไฟล์ PNG จาก OSM]
  B --> C[3. วางใน public/tiles + เปิด .env]
  C --> D[ทดสอบ /track]
```

1. **กำหนดพื้นที่** — ไม่ต้องทั้งประเทศ เอาเฉพาะจังหวัด/เส้นทางที่รถวิ่งจริง  
2. **สร้างชุด raster** `{z}/{x}/{y}.png` จากข้อมูล OpenStreetMap (ODbL)  
3. **วางบน server** + ตั้ง `.env` + ทดสอบ

---

## ขั้นที่ 1 — กำหนดพื้นที่ (bbox)

เลือกกล่องพิกัดที่ครอบคลุมงานเก็บขน (ยิ่งเล็ก ยิ่งเร็ว / ไฟล์น้อย)

| ช่วง (ตัวอย่าง) | bbox (minLng, minLat, maxLng, maxLat) | หมายเหตุ |
|-----------------|----------------------------------------|----------|
| กรุงเทพ + ปริมณฑล | `100.3, 13.5, 101.0, 14.2` | เหมาะทดสอบ |
| ภาคกลาง (กว้างขึ้น) | `99.0, 13.0, 101.5, 15.5` | หลายจังหวัด |
| จังหวัดเดียว | ดูจาก [boundingbox.klokantech.com](https://boundingbox.klokantech.com/) | แนะนำ production |

**Zoom ที่แนะนำ**

| Zoom | ใช้ทำอะไร |
|------|-----------|
| 0–9 | ภาพรวมประเทศ/ภาค (ไฟล์น้อย) |
| 10–14 | หน้าติดตามลูกค้า — **สำคัญที่สุด** |
| 15–16 | ซูมละเอียด (ไฟล์เพิ่มมาก — เปิดเฉพาะเมื่อจำเป็น) |

> เริ่มที่ **z 0–14** ก่อน ถ้าแผนที่ดูไม่ละเอียดค่อยเพิ่ม z15–16 เฉพาะเมืองหลัก

---

## ขั้นที่ 2 — สร้างไฟล์ tile

เลือกวิธีใดวิธีหนึ่ง (ทำนอกเครื่อง dev หรือเครื่อง build แยก แล้ว copy ขึ้น server)

### วิธี A — Planetiler (แนะนำ — เร็ว, ได้โฟลเดอร์ `{z}/{x}/{y}.png`)

1. ติดตั้ง [Java 17+](https://adoptium.net/) และดาวน์โหลด [Planetiler](https://github.com/onthegomap/planetiler/releases)  
2. ดาวน์โหลด extract OSM ของไทย/ภาค (เช่น [Geofabrik Thailand](https://download.geofabrik.de/asia/thailand.html)) — ไฟล์ `.osm.pbf`  
3. รัน (ตัวอย่าง — ปรับ path และ bbox ตามเครื่อง):

```bash
java -Xmx4g -jar planetiler.jar \
  --download \
  --area=thailand \
  --bounds=100.3,13.5,101.0,14.2 \
  --output=tiles-output \
  --format=png
```

4. ผลลัพธ์ควรเป็นโครงสร้างแบบ `tiles-output/{z}/{x}/{y}.png` (ชื่อโฟลเดอร์อาจตามเวอร์ชัน Planetiler — ดู README ล่าสุด)

> ถ้า Planetiler ออกเป็น MBTiles (`.mbtiles`) ให้ใช้ขั้นตอน **แปลง MBTiles → XYZ** ในวิธี C

### วิธี B — Mobile Atlas Creator (MobAC) — GUI ง่าย พื้นที่เล็ก

เหมาะ bbox เล็ก (เมืองเดียว / กรุงเทพ)

1. ติดตั้ง [MobAC](https://mobac.sourceforge.io/)  
2. เลือกแหล่ง tile: **OpenStreetMap Mapnik** (ใช้เฉพาะตอน **สร้าง** บนเครื่อง build — ไม่ใช่ให้ลูกค้าโหลดจาก OSM ตรง)  
3. ลากกรอบพื้นที่ → เลือก zoom 10–14  
4. Export format: **Folder / MBTiles** → ได้ `{z}/{x}/{y}.png`

### วิธี C — มีไฟล์ `.mbtiles` แล้ว → แตกเป็นโฟลเดอร์ XYZ

ใช้ [mb-util](https://github.com/mapbox/mbutil) หรือ GDAL:

```bash
pip install mbutil
mb-util map.mbtiles public_tiles_export --image_format=png
```

โฟลเดอร์ `public_tiles_export` จะมี `{z}/{x}/{y}.png`

---

## ขั้นที่ 3 — วางไฟล์บนโปรเจกต์ TES

โครงสร้างที่ระบบคาดหวัง:

```text
public/tiles/
  10/
    500/
      300.png
  11/
    ...
  14/
    ...
```

**คำสั่งตัวอย่าง (Windows / PowerShell)**

```powershell
# สมมติ export อยู่ที่ D:\map-export\tiles
Remove-Item -Recurse -Force C:\xampp\htdocs\tesgroup\public\tiles\* -Exclude .gitkeep
Copy-Item -Recurse D:\map-export\tiles\* C:\xampp\htdocs\tesgroup\public\tiles\
```

**ขนาดดิสก์ (โดยประมาณ)**

| พื้นที่ | z 10–14 | หมายเหตุ |
|---------|---------|----------|
| กรุงเทพ | หลักร้อย MB – ~1 GB | ขึ้นกับสไตล์/ความละเอียด |
| ภาคกลาง | หลาย GB | วางแผน disk บน production |

ไฟล์ tile **ไม่จำเป็นต้อง commit Git** — อัปโหลดขึ้น server แยก (rsync / deploy script)

---

## ขั้นที่ 4 — ตั้งค่า `.env`

```env
TRACK_USE_LOCAL_TILES=true
```

ไม่ต้องลบ `TRACK_OSM_TILE_URL` — เมื่อ `true` ระบบจะไม่ใช้ URL นั้นสำหรับหน้า `/track`

(ค่าอื่นที่เกี่ยวข้อง — ดู `.env.example`)

```env
TRACK_POLL_SECONDS=20
TRACK_ETA_AVG_SPEED_KMH=28
TRACK_ROUTE_ENABLED=true
```

จากนั้น:

```bash
php artisan config:clear
```

---

## ขั้นที่ 5 — ทดสอบ

### 5.1 ทดสอบ tile ตรง ๆ

เปิดเบราว์เซอร์ (แทน z/x/y ด้วยไฟล์ที่มีจริงในโฟลเดอร์):

```text
https://tesgroup.local/tiles/12/3200/2000.png
```

- ได้รูปแผนที่ = สำเร็จ  
- 404 = ยังไม่มีไฟล์ระดับ zoom/n นั้น หรือวาง path ผิด

### 5.2 ทดสอบหน้าติดตาม

1. สร้างรายการ → กด **กำลังเดินทาง** → copy ลิงก์ `/track/{token}`  
2. เปิดลิงก์ — แผนที่ต้องโหลดจากโดเมนคุณ (ดู Network ใน DevTools ควรเป็น `/tiles/...` ไม่ใช่ `openstreetmap.org`)  
3. มุมแผนที่ต้องมีข้อความ © OpenStreetMap (มีในโค้ดแล้ว)

### 5.3 Production

- ใส่ **cache** ที่ nginx สำหรับ `/tiles/*.png` (cache 1–7 วัน)  
- ไม่ commit `public/tiles/**/*.png` ลง Git  
- backup ชุด tile แยกจากโค้ด

---

## กฎ OpenStreetMap (สรุป)

| หัวข้อ | ทำอย่างไร |
|--------|-----------|
| ลิขสิทธิ์ข้อมูล | ข้อมูลแผนที่มาจาก OSM ภายใต้ **ODbL** — แสดง attribution |
| Attribution | หน้า `/track` แสดง © OpenStreetMap แล้ว — **ห้ามลบ** |
| Tile server สาธารณะ | **อย่า** ให้ลูกค้า production ไปดึง `tile.openstreetmap.org` — ใช้ tile บน server เราแทน |
| การสร้าง tile | ดาวน์โหลด/เรนเดอร์จาก OSM บนเครื่องเรา = ถูกทาง ถ้าไม่ส่ง traffic กลับไปที่ OSM ตอนลูกค้าเปิดแผนที่ |

---

## Checklist ก่อน Go-live

- [ ] กำหนด bbox ครอบเส้นทางจริง  
- [ ] สร้าง tile z อย่างน้อย **10–14**  
- [ ] copy ไป `public/tiles/` บน server  
- [ ] `TRACK_USE_LOCAL_TILES=true`  
- [ ] ทดสอบ URL `/tiles/{z}/{x}/{y}.png` ไม่ 404 ในพื้นที่ใช้งาน  
- [ ] ทดสอบ `/track/{token}` บนมือถือ + LINE  
- [ ] มี disk / backup ชุด tile  

---

## เอกสารที่เกี่ยวข้อง

- [`PLAN_LINE_REALTIME_DRIVER_TRACKING.md`](./PLAN_LINE_REALTIME_DRIVER_TRACKING.md) — Phase 4 tiles  
- [`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md) — Phase 7a  
- [`NGROK.md`](./NGROK.md) — ทดสอบลิงก์ LINE จากเครื่อง local  
- [`UAT_LINE_COLLECTION.md`](./UAT_LINE_COLLECTION.md) — UAT รวม tiles  

---

*อัปเดต: พ.ค. 2026*
