# ระบุภูมิภาคโรงพยาบาล / โรงกำจัด (อัตโนมัติ)

เอกสารอ้างอิงการทำงานของสคริปต์ **ระบุภูมิภาค** — ใช้รายการจังหวัดในฐานข้อมูล + แมปพิกัดจากเขตจังหวัดแบบ **offline** (ไม่เรียก Google/OSM ตอนระบุภูมิภาค)

เอกสารที่เกี่ยวข้อง:

- [`GOOGLE_MAPS.md`](./GOOGLE_MAPS.md) — เติม/ค้นหา **พิกัด** โรงพยาบาล (เก็บใน `tb_hospital`)
- [`checklists/step1-zone-hierarchy.md`](./checklists/step1-zone-hierarchy.md) — โครงสร้างภาค / สาย (`tb_parent_zone`)

---

## ภาพรวม

```mermaid
flowchart TD
    A[โรงที่ยังไม่มี parent_zone_id] --> B{อ่านชื่อ + หมายเหตุ + zone_id}
    B -->|พบชื่อจังหวัด| C[รายการจังหวัดในระบบ]
    B -->|ไม่พบ| D{มี latitude + longitude?}
    D -->|ใช่| E[Point-in-polygon กับ GeoJSON]
    D -->|ไม่| F[ข้าม]
    E --> G[ชื่อจังหวัดไทย]
    C --> H[แมปจังหวัด → รหัสภาค 7 ภาค]
    G --> H
    H --> I[บันทึก parent_zone_id ระดับภาค]
```

| ขั้น | แหล่งข้อมูล | เรียก API ภายนอก? |
|------|-------------|-------------------|
| 1. จากข้อความ | `tb_thailand_province` หรือ `config/thailand_provinces.php` | ไม่ |
| 2. จากพิกัด | `tb_hospital.latitude` / `longitude` + `database/data/thailand_provinces.geojson` | ไม่ |
| ผลลัพธ์ | `tb_hospital.parent_zone_id` → แถวภาคใน `tb_parent_zone` | — |

**หมายเหตุ:** สคริปต์นี้ **ไม่เก็บพิกัดซ้ำ** — อ่านพิกัดที่มีอยู่แล้วในตารางโรงพยาบาล (มักมาจากสคริปต์ [เติมพิกัด](./GOOGLE_MAPS.md) หรือฟอร์มเพิ่ม/แก้โรง)

---

## ข้อมูลที่เก็บที่ไหน

### 1. พิกัดโรงพยาบาล (input สำหรับขั้นแมปพิกัด)

| ตาราง | คอลัมน์ | หมายเหตุ |
|--------|--------|----------|
| `tb_hospital` | `latitude`, `longitude` | string, nullable |
| `tb_factory` | `latitude`, `longitude` | โรงกำจัด (ถ้ามี) |

ดู/แก้ UI: หน้าโรงพยาบาล → รายละเอียด / แก้ไข → ส่วน **พิกัดและเวลาเปิด–ปิด**

### 2. รายการจังหวัด → ภาค (lookup หลังรู้ชื่อจังหวัด)

| แหล่งหลัก | ตาราง / ไฟล์ |
|-----------|----------------|
| ฐานข้อมูล (แนะนำ) | `tb_thailand_province` — ชื่อไทย, `region_code`, `aliases` |
| สำรอง / seed | `config/thailand_provinces.php` |
| ชื่อ GeoJSON → ไทย | `config/thailand_province_geo_names.php` |

จัดการ UI: **ภูมิภาคและสายงาน → จังหวัด** (`/parent-zones/provinces`) — ปุ่ม **ซิงก์จาก config** อัปเดต 77 จังหวัด

### 3. เขตจังหวัดสำหรับ point-in-polygon (offline)

| ไฟล์ | บทบาท |
|------|--------|
| [`database/data/thailand_provinces.geojson`](../database/data/thailand_provinces.geojson) | Polygon 77 จังหวัด — ใช้เทียบ **lat/lng → จังหวัด** |

- แหล่งข้อมูล polygon: [apisit/thailand.json](https://github.com/apisit/thailand.json) (ชื่อจังหวัดใน properties เป็นภาษาอังกฤษ)
- **ไม่ใช่** ตารางในฐานข้อมูล และ **ไม่ใช่** ไฟล์ที่ sync พิกัดจาก Google
- ขนาดประมาณ ~1.1 MB — ต้อง **deploy ไป production/staging** คู่กับโค้ด (git pull แล้วมีไฟล์)

การตั้ง path (ถ้าต้องการย้ายไฟล์):

```php
// config/thailand_provinces.php
'geojson_path' => database_path('data/thailand_provinces.geojson'),
'geo_bounds' => [ 'min_lat' => 5.0, 'max_lat' => 20.5, 'min_lng' => 97.0, 'max_lng' => 105.8 ],
```

### 4. ผลลัพธ์ภูมิภาค

| ตาราง | คอลัมน์ | ค่า |
|--------|--------|-----|
| `tb_hospital` / `tb_factory` | `parent_zone_id` | FK → `tb_parent_zone.id` ระดับ **ภาค** (7 ภาค) |

รหัสภาคมาตรฐาน: `BANGKOK`, `CENTRAL`, `NORTH`, `EAST`, `WEST`, `SOUTH`, `NORTHEAST` (ใน `tb_parent_zone.parent_zone_code`)

---

## ลำดับการ resolve (โค้ด)

คลาสหลัก: `App\Services\HospitalRegionAssignerService`

1. **`resolveFromText()`** — รวมข้อความแล้วหาชื่อจังหวัด  
   - โรงพยาบาล: `hospital_name`, `note`, `zone_id`  
   - โรงกำจัด: `full_name`, `shot_name`, `address`, `note`, `factory_code`  
   - ใช้ `App\Support\ThailandProvinceRegionMapper::extractProvinceFromText()`
2. **`resolveFromCoordinates()`** — ถ้าข้อ 1 ไม่เจอ และมี lat/lng ที่ใช้ได้  
   - ใช้ `App\Services\ThailandProvinceGeoLookup::provinceAt(lat, lng)`  
   - อัลกอริทึม: bounding box คร่าว → ray casting ใน polygon
3. **`ThailandProvinceRegionMapper::regionCodeForProvince()`** — จังหวัด → รหัสภาค (อ่านจาก catalog DB หรือ config)

แหล่งที่แสดงใน Dry run:

| `source` ในโค้ด | ข้อความในรายงาน |
|-----------------|------------------|
| `catalog` | รายการจังหวัด |
| `coordinates` | พิกัด (แมปเขต) |

---

## UI และสคริปต์

| รายการ | URL / คำสั่ง |
|--------|----------------|
| ระบุภูมิภาค รพ. | `/settings/scripts/assign-hospital-regions` |
| ระบุภูมิภาค โรงกำจัด | `/settings/scripts/assign-factory-regions` |
| จัดการจังหวัด | `/parent-zones/provinces` |
| เติมพิกัด รพ. | `/settings/scripts/fill-hospital-coordinates` |
| รายการรพ. (กรองยังไม่มีภูมิภาค) | `/hospitals?status=active&region_status=missing` |
| รายการรพ. (มีภูมิภาคแล้ว) | `/hospitals?status=active&region_status=assigned` |

### Dry run / บันทึก

- **Dry run** — ไม่เขียน DB; แสดงตัวอย่าง + สรุป `resolved` / `skipped_no_match`
- **บันทึกภูมิภาค** — ใช้ผล Dry run จาก cache (ไม่วิเคราะห์ซ้ำ) แล้ว `UPDATE parent_zone_id`

Job: `App\Services\RegionAssignJobService` (batch, cache preview 24 ชม.)

### Artisan

```bash
# โรงพยาบาล — dry run (ค่าเริ่มต้นไม่บันทึก)
php artisan hospitals:assign-regions

# บันทึกจริง
php artisan hospitals:assign-regions --execute

# โรงกำจัด
php artisan factories:assign-regions
php artisan factories:assign-regions --execute

# โหลด/ซิงก์รายการจังหวัดจาก config
php artisan db:seed --class=ThailandProvinceSeeder
```

---

## เงื่อนไขที่ข้าม (ไม่อัปเดต)

- มี `parent_zone_id` อยู่แล้ว (โหมดค่าเริ่มต้น: เฉพาะที่ยังไม่มีภูมิภาค)
- ผูก **สายงาน** แล้ว (`parent_zone` เป็น route) — `skipped_has_route`
- ไม่พบจังหวัดจากข้อความ **และ** ไม่มีพิกัด / พิกัด `0,0` / นอกกรอบไทย — `skipped_no_match`
- `inactive != 0` (ค่าเริ่มต้นไม่รวม)

---

## Deploy / ตรวจสอบหลัง deploy

ดู checklist: [`checklists/hospital-region-assign.md`](./checklists/hospital-region-assign.md)

สรุปสั้น ๆ:

1. มีไฟล์ `database/data/thailand_provinces.geojson` บนเซิร์ฟเวอร์ (readable โดย PHP)
2. รัน migration ตาราง `tb_thailand_province` (ถ้ายังไม่มี)
3. ซิงก์จังหวัด: หน้า UI **ซิงก์จาก config** หรือ `ThailandProvinceSeeder`
4. เปิดสคริปต์ระบุภูมิภาค → **Dry run** → ตรวจตัวอย่างแหล่ง `พิกัด (แมปเขต)` → **บันทึก**

ทดสอบ unit (ไม่ใช้ DB จริงถ้า phpunit ตั้ง sqlite `:memory:`):

```bash
php artisan test --filter=ThailandProvinceGeoLookup
php artisan test --filter=ThailandProvinceRegionMapper
php artisan test --filter=FactoryRegionAssigner
```

---

## ไฟล์โค้ดอ้างอิง

| ไฟล์ | บทบาท |
|------|--------|
| `app/Services/ThailandProvinceGeoLookup.php` | โหลด GeoJSON, point-in-polygon |
| `app/Services/HospitalRegionAssignerService.php` | รวม text + coordinates |
| `app/Services/RegionAssignJobService.php` | Job หน้าเว็บ, Dry run cache |
| `app/Services/ThailandProvinceCatalog.php` | Cache รายการจังหวัดจาก DB/config |
| `app/Support/ThailandProvinceRegionMapper.php` | หาจังหวัดในข้อความ, แมปภาค |
| `database/seeders/ThailandProvinceSeeder.php` | seed + ปิดจังหวัดที่ไม่อยู่ใน config |
| `config/thailand_provinces.php` | 77 จังหวัด + path GeoJSON |
| `config/thailand_province_geo_names.php` | ชื่ออังกฤษใน GeoJSON → ไทย |

---

## คำถามที่พบบ่อย

**Q: พิกัด sync จาก Google เก็บที่ไหน?**  
A: ใน `tb_hospital.latitude` / `longitude` — ไม่มีตารางแยก

**Q: GeoJSON คือพิกัดที่ sync มาหรือเปล่า?**  
A: ไม่ใช่ — เป็น **ขอบเขตจังหวัด** สำหรับแปลงจุด lat/lng เป็นชื่อจังหวัด

**Q: ทำไมมีพิกัดแล้วยังไม่ระบุภูมิภาค?**  
A: ตรวจว่าไฟล์ GeoJSON อยู่บนเซิร์ฟเวอร์, พิกัดไม่ใช่ `0,0`, และรัน Dry run หลัง deploy โค้ดรุ่นใหม่

**Q: ต่างจากสคริปต์เติมพิกัดอย่างไร?**  
A: **เติมพิกัด** = หาพิกัดจาก API แล้วเขียน lat/lng · **ระบุภูมิภาค** = อ่าน lat/lng (หรือชื่อ) แล้วเขียน `parent_zone_id` — แนะนำมีพิกัดก่อน แล้วค่อยระบุภูมิภาค
