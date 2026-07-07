# PR Checklist — Database queries & duplicate prevention

ใช้ตอน **review PR** หรือ **self-review ก่อน merge** งานที่แตะ Laravel ใต้ `app/`  
อ้างอิง: [`SchemaCache`](../app/Support/SchemaCache.php), [Cursor rule `schema-cache-and-queries`](../../.cursor/rules/schema-cache-and-queries.mdc)

---

## วิธีใช้

1. Reviewer หรือผู้เปิด PR ติ๊กทุกข้อที่เกี่ยวข้องกับ diff
2. ถ้า PR **ไม่แตะ** PHP service/controller เลย → ข้ามเอกสารนี้ได้
3. ถ้ามีข้อใดติ๊กไม่ได้ → แก้ก่อน merge หรืออธิบายใน PR ว่าทำไมยกเว้น

---

## 1. Schema introspection (บังคับ)

- [ ] **ไม่มี** `Schema::hasTable` / `Schema::hasColumn` ใหม่ใน `app/` (ยกเว้น `app/Support/SchemaCache.php`)
- [ ] ใช้ `App\Support\SchemaCache::hasTable()` / `hasColumn()` แทน
- [ ] ไม่เรียก `Schema::getColumnListing()` ใน service/controller — ให้ผ่าน `SchemaCache`

ตรวจอัตโนมัติ (ต้องไม่มี output):

```bash
rg "Schema::has(Table|Column)" app/ --glob '!app/Support/SchemaCache.php'
```

---

## 2. Lookup ข้อมูลซ้ำใน loop (บังคับถ้ามี loop / หลาย record)

- [ ] ไม่ query ชื่อ user / รพ. / โรงงาน / ประเภทขยะ **ทีละแถว** ใน loop
- [ ] รวบรวม id ทั้งหมดก่อน แล้ว `whereIn` **ครั้งเดียว** (ดูตัวอย่าง `TransactionEditHistoryService::buildValueResolverFromMany`)
- [ ] format log / timeline / รายการย่อยใช้ resolver ที่ build ครั้งเดียวต่อ request

```php
// ❌ ใน foreach แต่ละ log
$hospital = Hospital::find($id);

// ✅ ก่อน loop
$resolver = $this->buildValueResolverFromMany($allChangeSets);
```

---

## 3. ค่าที่ resolve ซ้ำต่อ request (บังคับถ้าเช็คตาราง/view)

- [ ] ชื่อตาราง live vs archive / unified view resolve **ครั้งเดียว** แล้วส่งต่อ (ดู `TransactionTables`, `TransactionUnifiedQueryService`)
- [ ] method ที่ถูกเรียกจาก **layout + controller** (เช่น `pendingCount()`) มี memoize ต่อ request
- [ ] ไม่เรียก `resolveIndexTable()` / `hasTransactionArchive()` ซ้ำใน method เดียว

---

## 4. Eloquent & relations (แนะนำ)

- [ ] รายการที่แสดงหลายแถวใช้ `with([...])` eager load คอลัมน์ที่จำเป็น
- [ ] ไม่มี N+1 ชัดเจน (ดู log `Duplicate queries detected` หลังทดสอบหน้าที่แก้)
- [ ] `select()` เฉพาะคอลัมน์ที่ใช้ — ไม่ `SELECT *` โดยไม่จำเป็น

---

## 5. ทดสอบ (บังคับหลังแก้ logic)

- [ ] รัน unit/feature test ที่เกี่ยวข้อง (`php artisan test --filter=...`)
- [ ] test ที่สร้าง/ลบตารางยังผ่าน — `TestCase` เรียก `SchemaCache::reset()` แล้ว
- [ ] ถ้าแก้หน้าเว็บ: เปิดหน้าจริงแล้วดู log ไม่มี `Duplicate queries detected` สำหรับ SQL ชุดเดิมซ้ำ

---

## 6. ข้อยกเว้นที่ยอมรับได้ (ต้องอธิบายใน PR)

| กรณี | เงื่อนไข |
|------|----------|
| `Schema::` ใน migration | ใช้ได้ใน `database/migrations/` |
| `Schema::` ใน test สร้างตารางชั่วคราว | ใช้ได้ใน `tests/` |
| Command รันครั้งเดียว (artisan) | duplicate ต่อ request ไม่ critical แต่ยังควรใช้ `SchemaCache` เพื่อความสม่ำเสมอ |

---

## สรุปสำหรับผู้ review (1 นาที)

| คำถาม | ผ่านเมื่อ |
|--------|-----------|
| มี `Schema::has*` ใหม่ใน `app/` ไหม? | ไม่มี |
| มี loop ที่โหลด entity ทีละ id ไหม? | ไม่มี / แก้เป็น batch แล้ว |
| method นี้ถูกเรียกจาก 2 ที่ใน request เดียวไหม? | memoize หรือ share context แล้ว |
| รัน test แล้วไหม? | ผ่าน / ระบุ scope |

---

*อัปเดต: 2026-07-07 — หลัง migrate ทั้ง `app/` มา `SchemaCache`*
