## Summary

<!-- อธิบายสั้น ๆ ว่า PR นี้ทำอะไร -->

## Test plan

- [ ] `php artisan test --filter=...` (ระบุ filter หรือไฟล์ที่รัน)
- [ ] ทดสอบหน้า/API ที่เกี่ยวข้องด้วยตนเอง (ถ้ามี UI หรือ HTTP flow)

## Database / duplicate queries

<!-- ข้ามส่วนนี้ถ้า PR ไม่แตะ `app/**/*.php` -->

ดูรายละเอียดเต็ม: [`docs/checklists/pr-database-queries.md`](docs/checklists/pr-database-queries.md)

- [ ] ไม่มี `Schema::hasTable` / `Schema::hasColumn` ใหม่ใน `app/` (ยกเว้น `SchemaCache.php`)
- [ ] ใช้ `SchemaCache` สำหรับเช็ค schema
- [ ] ไม่มี lookup user/รพ./โรงงานซ้ำใน loop (batch `whereIn` ถ้ามีหลาย record)
- [ ] ไม่มี method ที่ query ซ้ำเมื่อถูกเรียกจาก layout + controller โดยไม่ memoize
- [ ] ตรวจ grep: `rg "Schema::has(Table|Column)" app/ --glob '!app/Support/SchemaCache.php'` → ไม่มีผลลัพธ์
