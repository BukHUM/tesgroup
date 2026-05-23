# คู่มือติดตั้ง Tile Server และ OSRM สำหรับหน้าติดตาม `/track`

เอกสารนี้สรุปการติดตั้ง **บริการแผนที่และเส้นทางบนเซิร์ฟเวอร์ production** (Docker / aaPanel) สำหรับระบบ TES — หน้าลูกค้า `/track/{token}`

| บริการ | หน้าที่ | ใน TES ใช้ผ่าน |
|--------|--------|----------------|
| **Tile Server** | พื้นหลังแผนที่ (รูป PNG `{z}/{x}/{y}.png`) | `TRACK_OSM_TILE_URL` หรือ `TRACK_USE_LOCAL_TILES` |
| **OSRM** | คำนวณเส้นทางถนน + ระยะทาง + ETA | `TRACK_OSRM_URL` |

> **โค้ด Laravel พร้อมแล้ว** — production ส่วนใหญ่แค่ตั้งค่า `.env` ไม่ต้องแก้โค้ด ถ้า URL tile เป็นรูปแบบ `{z}/{x}/{y}.png` มาตรฐาน

**เอกสารที่เกี่ยวข้อง**

- สร้าง tile ใส่ในโปรเจกต์ Laravel โดยตรง (`public/tiles/`) → [`TRACK_LOCAL_TILES.md`](./TRACK_LOCAL_TILES.md)
- แผน LINE + realtime tracking → [`PLAN_LINE_REALTIME_DRIVER_TRACKING.md`](./PLAN_LINE_REALTIME_DRIVER_TRACKING.md)

---

## ภาพรวมสถาปัตยกรรม (แนะนำ production)

```text
[ลูกค้าเปิด /track จาก LINE]
        │
        ├─► โหลด PNG tiles ──► https://tiles.example.com/{z}/{x}/{y}.png
        │                      (TileServer GL หรือ nginx static)
        │
        └─► TES Laravel poll พิกัด + ขอเส้นทาง
                └─► https://osrm.example.com/route/v1/driving/...
                    (OSRM container)
```

| โหมด | เมื่อไหร่ใช้ |
|------|-------------|
| **Tile + OSRM แยกเครื่อง (aaPanel + Docker)** | Production — แนะนำ |
| **Tile ใน `public/tiles/` บนเครื่องแอป** | Dev / แอปกับ tile อยู่เครื่องเดียวกัน → ดู [`TRACK_LOCAL_TILES.md`](./TRACK_LOCAL_TILES.md) |
| **OSM / project-osrm.org สาธารณะ** | ทดสอบเท่านั้น — ไม่เหมาะ production |

---

## ส่วนที่ 1 — Tile Server

หน้า `/track` ใช้ Leaflet `L.tileLayer` — ต้องการ **raster PNG** แบบ `{z}/{x}/{y}.png`  
**ไม่ใช่** OSRM Tile Service (vector) และ **ไม่ควร** bulk โหลดจาก `tile.openstreetmap.org` ใน production

### 1.1 เลือกวิธีติดตั้ง

| วิธี | เหมาะกับ | ต้องรัน container ถาวร? |
|------|----------|---------------------------|
| **A. TileServer GL** | มี Docker, เก็บเป็น `.mbtiles` ไฟล์เดียว | ใช่ |
| **B. nginx + โฟลเดอร์ PNG** | ต้องการเร็ว/เบาที่สุด | ไม่ (แค่ nginx) |
| **C. Laravel `public/tiles/`** | แอปกับ tile อยู่เครื่องเดียวกัน | ไม่ |

เอกสารนี้เน้น **A และ B** บนเซิร์ฟเวอร์แยก (aaPanel)

---

### 1.2 วิธี A — TileServer GL (Docker)

#### ขั้นที่ 1: เตรียมไฟล์ `.mbtiles`

สร้างชุดแผนที่จากข้อมูล OpenStreetMap (ODbL) แล้ว export เป็น MBTiles:

- **MobAC** (GUI, พื้นที่เล็ก) — ดูรายละเอียดใน [`TRACK_LOCAL_TILES.md`](./TRACK_LOCAL_TILES.md)
- **Planetiler** — เร็ว, รองรับ bbox (แนะนำเมื่อพื้นที่ใหญ่)
- แปลงโฟลเดอร์ `{z}/{x}/{y}.png` → `.mbtiles` ด้วยเครื่องมืออื่น ถ้ามีอยู่แล้ว

**พื้นที่และ zoom แนะนำ (TES)**

| ค่า | ตัวอย่าง | หมายเหตุ |
|-----|---------|----------|
| bbox | `100.3,13.5,101.0,14.2` (กทม.) | ยิ่งเล็ก ไฟล์ยิ่งน้อย |
| zoom | 10–14 | หน้าติดตามลูกค้าใช้ช่วงนี้เป็นหลัก |

#### ขั้นที่ 2: โครงสร้างโฟลเดอร์บนเซิร์ฟเวอร์

```bash
mkdir -p /www/tileserver/data
# วางไฟล์ เช่น thailand-bkk.mbtiles ใน /www/tileserver/data/
```

#### ขั้นที่ 3: `docker-compose.yml`

สร้าง `/www/tileserver/docker-compose.yml`:

```yaml
services:
  tileserver:
    image: maptiler/tileserver-gl:latest
    container_name: tes-tileserver
    restart: unless-stopped
    ports:
      - "127.0.0.1:8080:8080"
    volumes:
      - ./data:/data
    command: --mbtiles /data/thailand-bkk.mbtiles
```

> เปลี่ยนชื่อไฟล์ `.mbtiles` ให้ตรงกับในโฟลเดอร์ `data/`

```bash
cd /www/tileserver
docker compose up -d
docker compose logs -f tileserver
```

#### ขั้นที่ 4: Reverse proxy + SSL (aaPanel)

1. สร้าง site `tiles.yourdomain.com`
2. **Reverse proxy** → `http://127.0.0.1:8080`
3. เปิด SSL (Let's Encrypt)

#### ขั้นที่ 5: หา URL template สำหรับ TES

1. เปิด `https://tiles.yourdomain.com` (หน้า UI ของ TileServer GL)
2. เลือกชุดข้อมูล → copy URL แบบ **Raster / XYZ** ที่ลงท้าย `{z}/{x}/{y}.png`
3. ทดสอบในเบราว์เซอร์ (แทนตัวเลขด้วยค่าจริง):

   `https://tiles.yourdomain.com/.../13/xxxx/yyyy.png`

   ต้องเห็นรูปแผนที่ ไม่ใช่ JSON/HTML

#### ขั้นที่ 6: ตั้งค่า `.env` บน TES

```env
TRACK_USE_LOCAL_TILES=false
TRACK_OSM_TILE_URL=https://tiles.yourdomain.com/.../{z}/{x}/{y}.png
```

> ใส่ URL **เต็ม** ตามที่ TileServer GL แสดง — ห้ามเดา path

```bash
php artisan config:clear
```

---

### 1.3 วิธี B — nginx เสิร์ฟโฟลเดอร์ PNG (ไม่มี container ถาวร)

เหมาะเมื่อมีโฟลเดอร์ `{z}/{x}/{y}.png` อยู่แล้ว (จาก MobAC, Planetiler, หรือ `track:install-tiles`)

#### ขั้นที่ 1: วางไฟล์

```text
/www/wwwroot/tiles/
  10/500/300.png
  11/...
  14/...
```

#### ขั้นที่ 2: site ใน aaPanel

- โดเมน: `tiles.yourdomain.com`
- Root: `/www/wwwroot/tiles`
- SSL เปิด

ตัวอย่าง location ใน nginx (aaPanel อาจสร้างให้อัตโนมัติ):

```nginx
location ~* \.png$ {
    expires 7d;
    add_header Cache-Control "public";
    try_files $uri =404;
}
```

#### ขั้นที่ 3: `.env` บน TES

```env
TRACK_USE_LOCAL_TILES=false
TRACK_OSM_TILE_URL=https://tiles.yourdomain.com/{z}/{x}/{y}.png
```

---

### 1.4 วิธี C — Tile บนเครื่องแอป Laravel (สรุป)

```env
TRACK_USE_LOCAL_TILES=true
```

ไฟล์อยู่ที่ `public/tiles/` — ดูขั้นตอนเต็มใน [`TRACK_LOCAL_TILES.md`](./TRACK_LOCAL_TILES.md)

---

### 1.5 สร้าง PNG ด้วย Docker บนเครื่อง dev (อ้างอิง)

ในโปรเจกต์ TES มีคำสั่งช่วยสร้าง tile ใส่ `public/tiles/`:

```bash
php artisan track:generate-tiles --docker   # OSM จริง (ต้องมี Docker)
php artisan track:install-tiles           # จาก storage/tiles-import/
php artisan track:tiles-status
```

นำโฟลเดอร์ที่ได้ไปวางบน tile server (วิธี B) หรือแปลงเป็น `.mbtiles` สำหรับ TileServer GL

---

## ส่วนที่ 2 — OSRM (Route Calculator)

TES เรียก endpoint:

```http
GET {TRACK_OSRM_URL}/route/v1/driving/{lng1},{lat1};{lng2},{lat2}?overview=full&geometries=geojson&steps=false
```

อ้างอิง: [OSRM Backend — Using Docker](https://github.com/Project-OSRM/osrm-backend#using-docker)

### 2.1 ความต้องการเครื่อง

| พื้นที่ OSM | ไฟล์ PBF (โดยประมาณ) | RAM ตอน preprocess |
|-------------|---------------------|-------------------|
| ทั้งไทย | ~300 MB | **8 GB+ แนะนำ** |
| จังหวัด / bbox เล็ก | เล็กกว่า | 2–4 GB |

ดาวน์โหลดข้อมูลไทย: [Geofabrik — Thailand](https://download.geofabrik.de/asia/thailand.html)

### 2.2 เตรียมโฟลเดอร์

```bash
mkdir -p /www/osrm/data
cd /www/osrm/data
wget -O thailand-latest.osm.pbf https://download.geofabrik.de/asia/thailand-latest.osm.pbf
```

### 2.3 Pre-process (ครั้งเดียว — ใช้เวลานาน)

ใช้ pipeline **MLD** (แนะนำโดย OSRM):

```bash
cd /www/osrm/data

# 1) extract (นานที่สุด)
docker run -t --rm -v "${PWD}:/data" ghcr.io/project-osrm/osrm-backend \
  osrm-extract -p /opt/car.lua /data/thailand-latest.osm.pbf

# 2) partition
docker run -t --rm -v "${PWD}:/data" ghcr.io/project-osrm/osrm-backend \
  osrm-partition /data/thailand-latest.osrm

# 3) customize
docker run -t --rm -v "${PWD}:/data" ghcr.io/project-osrm/osrm-backend \
  osrm-customize /data/thailand-latest.osrm
```

หลังเสร็จจะมีไฟล์ `thailand-latest.osrm.*` ใน `/www/osrm/data/`

### 2.4 รัน OSRM ถาวร

สร้าง `/www/osrm/docker-compose.yml`:

```yaml
services:
  osrm:
    image: ghcr.io/project-osrm/osrm-backend:latest
    container_name: tes-osrm
    restart: unless-stopped
    ports:
      - "127.0.0.1:5000:5000"
    volumes:
      - ./data:/data
    command: osrm-routed --algorithm mld --ip 0.0.0.0 --port 5000 /data/thailand-latest.osrm
```

```bash
cd /www/osrm
docker compose up -d
docker compose logs -f osrm
```

### 2.5 Reverse proxy + SSL (aaPanel)

1. สร้าง `osrm.yourdomain.com`
2. Reverse proxy → `http://127.0.0.1:5000`
3. เปิด SSL

> ผูกพอร์ต `127.0.0.1:5000` เท่านั้น — ไม่เปิด OSRM ตรงสู่ internet โดยไม่มี proxy

### 2.6 ทดสอบ OSRM

```bash
curl "http://127.0.0.1:5000/route/v1/driving/100.5018,13.7563;100.5096,13.6040?overview=false"
```

ต้องได้ JSON `"code":"Ok"` และมี `routes`

หรือทดสอบผ่าน HTTPS:

```bash
curl "https://osrm.yourdomain.com/route/v1/driving/100.5018,13.7563;100.5096,13.6040?overview=false"
```

### 2.7 ตั้งค่า `.env` บน TES

```env
TRACK_ROUTE_ENABLED=true
TRACK_OSRM_URL=https://osrm.yourdomain.com
TRACK_OSRM_TIMEOUT_SECONDS=4
TRACK_ROUTE_CACHE_SECONDS=90
TRACK_ETA_AVG_SPEED_KMH=28
```

```bash
php artisan config:clear
```

ถ้า OSRM ไม่ตอบ ระบบยังแสดงระยะทาง/ETA แบบเส้นตรง (fallback) — หน้า `/track` ไม่พัง

### 2.8 อัปเดตข้อมูลถนน (ทุก 1–3 เดือน)

```bash
cd /www/osrm
docker compose down
cd data
wget -O thailand-latest.osm.pbf https://download.geofabrik.de/asia/thailand-latest.osm.pbf
# รัน extract → partition → customize ใหม่
cd ..
docker compose up -d
```

---

## ส่วนที่ 3 — ตั้งค่า `.env` รวม (Production)

ตัวอย่างเมื่อ tile และ OSRM อยู่คนละ subdomain:

```env
# ลิงก์ติดตาม
TRACK_TOKEN_TTL_HOURS=48
TRACK_POLL_SECONDS=20

# แผนที่ — tile server แยก
TRACK_USE_LOCAL_TILES=false
TRACK_OSM_TILE_URL=https://tiles.yourdomain.com/data/thailand-bkk/{z}/{x}/{y}.png

# เส้นทาง + ETA — OSRM แยก
TRACK_ROUTE_ENABLED=true
TRACK_OSRM_URL=https://osrm.yourdomain.com
TRACK_OSRM_TIMEOUT_SECONDS=4
TRACK_ROUTE_CACHE_SECONDS=90
TRACK_ETA_AVG_SPEED_KMH=28
```

> `TRACK_OSM_TILE_URL` ต้องแก้ path ให้ตรงกับ TileServer GL จริง

ค่าที่ใช้เฉพาะสร้าง tile ในเครื่อง dev (`TRACK_TILES_BBOX`, `TRACK_TILES_ZOOM_*`) ไม่จำเป็นบน production ถ้าไม่รัน `track:generate-tiles` บนเซิร์ฟเวอร์แอป

---

## ส่วนที่ 4 — Checklist ทดสอบหลังติดตั้ง

| # | ทดสอบ | ผลที่ต้องการ |
|---|--------|----------------|
| 1 | เปิด URL tile PNG ตรง ๆ | เห็นรูปแผนที่ |
| 2 | `curl` OSRM route | `"code":"Ok"` |
| 3 | `php artisan config:clear` บน TES | — |
| 4 | เปิด `/track/{token}` จริง | แผนที่โหลด, ไม่เป็นช่องว่างทั้งแผน |
| 5 | มีพิกัดคนขับ + ปลายทาง | เส้นทางบนแผนที่ (สีเข้มกว่าเส้นตรง) + แสดง ETA |
| 6 | ปิด container OSRM ชั่วคราว | ยังเห็นระยะทางแบบประมาณ (fallback) |

---

## ส่วนที่ 5 — ปัญหาที่พบบ่อย

### Tile

| อาการ | สาเหตุ / แก้ |
|--------|----------------|
| แผนที่ว่างทั้งจอ | URL ใน `.env` ผิด / ยังใช้ `TRACK_USE_LOCAL_TILES=true` แต่ไม่มีไฟล์ใน `public/tiles/` |
| กากบาทบางช่วง | ไม่มี tile ระดับ zoom นั้นใน bbox — ขยายพื้นที่หรือ zoom ตอน export |
| 502 จากโดเมน tile | reverse proxy ผิดพอร์ต / container ไม่รัน |

### OSRM

| อาการ | สาเหตุ / แก้ |
|--------|----------------|
| `osrm-extract` ถูก kill | RAM ไม่พอ — เพิ่ม RAM หรือใช้ extract พื้นที่เล็กลง |
| `NoRoute` | พิกัดนอกขอบเขต PBF |
| TES ไม่มีเส้นถนน แต่มีระยะทาง | timeout — เพิ่ม `TRACK_OSRM_TIMEOUT_SECONDS` |
| 502 จากโดเมน osrm | container ไม่รัน / proxy ผิด |

---

## ส่วนที่ 6 — ข้อควรรู้ด้านลิขสิทธิ์และการใช้งาน

| หัวข้อ | รายละเอียด |
|--------|------------|
| **ข้อมูล OSM** | ใช้ภายใต้ [ODbL](https://www.openstreetmap.org/copyright) — ต้องมี attribution (หน้า `/track` มีข้อความ OSM อยู่แล้ว) |
| **OSM tile สาธารณะ** | ห้ามใช้ production หนัก — ใช้ tile server ตัวเอง |
| **`router.project-osrm.org`** | demo เท่านั้น — production ใช้ self-host |
| **ซอฟต์แวร์ OSRM / TileServer GL** | โอเพ่นซอร์ส — ไม่เสียค่า license จ่ายแค่ทรัพยากรเซิร์ฟเวอร์ |

---

## สรุปสั้น

| บริการ | ติดตั้ง | ตั้งค่า TES |
|--------|---------|-------------|
| **Tile** | TileServer GL หรือ nginx + PNG | `TRACK_USE_LOCAL_TILES=false` + `TRACK_OSM_TILE_URL=...` |
| **OSRM** | Docker preprocess + `osrm-routed` | `TRACK_OSRM_URL=https://osrm...` |

ทั้งคู่แยกจากแอป Laravel ได้ — **ไม่ต้องแก้โค้ด** ถ้า URL ถูกต้อง
