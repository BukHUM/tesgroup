# Database Schema Audit — Baseline

**สร้างอัตโนมัติ:** `php artisan db:schema-audit --write=docs/DATABASE_SCHEMA_AUDIT_BASELINE.md`

| รายการ | ค่า |
|--------|-----|
| วันที่ | 2026-10-14 23:28:26 |
| Database | `tesgroup` |
| Blocking issues | ไม่ — พร้อม Phase 1 FK |

## ผลการตรวจ

| Severity | Check | Count | Detail |
|----------|-------|------:|--------|
| ok | Orphan tb_transaction_dtl.transaction_id → tb_transaction.id | 0 |  |
| ok | Orphan tb_transaction_dtl_archive.transaction_id → tb_transaction_archive.id | 0 |  |
| skip | Skip: dtl qrcode coverage | 0 |  |
| ok | Orphan tb_transaction_sign.transaction_id → tb_transaction.id | 0 |  |
| ok | Orphan tb_transaction_sign_archive.transaction_id → tb_transaction_archive.id | 0 |  |
| ok | Orphan tb_transaction.hospital_id → tb_hospital.id | 0 |  |
| ok | Orphan tb_transaction.factory_id → tb_factory.id | 0 |  |
| ok | tb_transaction.car_id = 0 (แก้ก่อน FK ด้วย migration sentinel) | 0 |  |
| ok | Orphan tb_transaction.waste_type_id → tb_waste_type.id | 0 |  |
| ok | Orphan tb_hospital_contract.hospital_id → tb_hospital.id | 0 |  |
| ok | tb_tank_qrcde tank_code ≠ qrcode | 0 |  |

## ขั้นตอนถัดไป

- รัน `php artisan migrate --force` หลัง migration Phase 1
- อ้างอิง [`PLAN_DATABASE_SCHEMA_MIGRATION.md`](./PLAN_DATABASE_SCHEMA_MIGRATION.md)
