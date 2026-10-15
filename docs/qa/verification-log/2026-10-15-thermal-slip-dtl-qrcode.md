# Verification — Mobile thermal slip MissingAttribute qrcode (2026-10-15)

## Symptom
แอปเวอร์ชันเดิมพิมพ์สลิปไม่สำเร็จ:
`The attribute [qrcode] … TransactionDtl` (HTTP 200, success false)

## Cause
- ไม่ใช่บั๊กแอปมือถือ — API `receipt` thermal สร้าง payload ไม่ได้
- หลัง phase 7 ลบคอลัมน์ `tb_transaction_dtl.qrcode` แล้ว
- `MobileReceiptThermalService::bagDetailWeightRows` ยังอ่าน `$detail->qrcode` ใต้ `Model::shouldBeStrict` (staging)

## Fix
อ่าน legacy label ผ่าน `SchemaCache` + `getAttributes()` เท่านั้น; ไม่มีคอลัมน์ → bag count = 1 ต่อแถว

## Tests
```
php artisan test --filter=MobileReceiptThermalServiceTest
→ PASS 3 tests, 41 assertions
```
