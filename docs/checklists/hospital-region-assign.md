# Checklist — ระบุภูมิภาค + GeoJSON offline

เอกสารหลัก: [`../HOSPITAL_REGION_ASSIGNMENT.md`](../HOSPITAL_REGION_ASSIGNMENT.md)

---

## ก่อน deploy

- [ ] โค้ดรุ่นใหม่มี `app/Services/ThailandProvinceGeoLookup.php` และ `HospitalRegionAssignerService` รองรับพิกัด
- [ ] ไฟล์ **`database/data/thailand_provinces.geojson`** อยู่ใน repo และจะถูก pull ไปเซิร์ฟเวอร์ (~1.1 MB)
- [ ] Migration `tb_thailand_province` รันบน staging/production แล้ว
- [ ] ซิงก์จังหวัด 77 รายการ: `php artisan db:seed --class=ThailandProvinceSeeder` หรือปุ่ม **ซิงก์จาก config** ใน UI

## หลัง deploy

- [ ] บนเซิร์ฟเวอร์: `test -r database/data/thailand_provinces.geojson` ผ่าน (หรือ path ตาม `config/thailand_provinces.geojson_path`)
- [ ] เปิด `/settings/scripts/assign-hospital-regions` — ไม่ error 500
- [ ] การ์ดสถิติ **ยังไม่ระบุ / ระบุแล้ว** คลิกไปรายการโรงได้
- [ ] **Dry run** — มีรายการ `resolved` และแหล่ง **พิกัด (แมปเขต)** สำหรับโรงที่มี lat/lng แต่ชื่อไม่มีจังหวัด
- [ ] ตรวจตัวอย่าง 5–10 แถวว่าจังหวัด/ภาคสมเหตุสมผล
- [ ] **บันทึกภูมิภาค** (หลัง Dry run) — จำนวน `updated` ตรงที่คาด
- [ ] `php artisan config:clear` หลังเปลี่ยน config (ถ้ามี)

## ทดสอบ (dev)

```bash
php artisan test --filter=ThailandProvinceGeoLookup
php artisan test --filter=ThailandProvinceRegionMapper
```

## ข้อควรระวัง

- GeoJSON **ไม่** แทนการ backup ฐานข้อมูล — เป็นแค่ข้อมูลเขตจังหวัด
- พิกัดผิด (`0,0`, นอกประเทศไทย) จะไม่แมป → ต้องแก้ที่ฟอร์มโรงหรือสคริปต์เติมพิกัด
- สคริปต์ไม่ทับรายการที่มีภูมิภาคหรือสายงานแล้ว (ค่าเริ่มต้น)
