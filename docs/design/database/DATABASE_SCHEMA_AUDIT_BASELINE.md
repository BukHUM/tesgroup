# Database Schema Audit Baseline

**อัปเดต:** 2026-05-26 14:08 (หลัง Phase 7b — DROP `email011`–`05`)

```text
Database schema audit — 2026-05-26 14:08:25
Connection: mysql / tesgroup

| Status | Check                                                                         | Count |
|--------|-------------------------------------------------------------------------------|-------|
| OK     | Orphan tb_transaction_dtl.transaction_id → tb_transaction.id                  | 0     |
| OK     | Orphan tb_transaction_dtl_archive.transaction_id → tb_transaction_archive.id  | 0     |
| SKIP   | Skip: dtl qrcode coverage                                                     | 0     |
| OK     | Orphan tb_transaction_sign.transaction_id → tb_transaction.id                 | 0     |
| OK     | Orphan tb_transaction_sign_archive.transaction_id → tb_transaction_archive.id | 0     |
| OK     | Orphan tb_transaction.hospital_id → tb_hospital.id                            | 0     |
| OK     | Orphan tb_transaction.factory_id → tb_factory.id                              | 0     |
| OK     | tb_transaction.car_id = 0 (แก้ก่อน FK ด้วย migration sentinel)                   | 0     |
| OK     | Orphan tb_transaction.waste_type_id → tb_waste_type.id                        | 0     |
| OK     | Orphan tb_hospital_contract.hospital_id → tb_hospital.id                      | 0     |
| OK     | tb_tank_qrcde tank_code ≠ qrcode                                              | 0     |

ไม่พบ orphan blocking — พร้อมเพิ่ม Foreign Key (Phase 1)
```

รันซ้ำ: `php artisan db:schema-audit`
