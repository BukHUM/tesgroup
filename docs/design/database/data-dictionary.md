# Data dictionary

Prefix: `tb_` / `corporate_` — ดู ADR-0001  
รายละเอียดคอลัมน์ครบถ้วนยังอยู่ใน migrations + [`DATABASE_SCHEMA_AUDIT_BASELINE.md`](DATABASE_SCHEMA_AUDIT_BASELINE.md)

## `tb_user_preferences`
คำอธิบาย: ค่าการแสดงผลของผู้ใช้แต่ละคน (sidebar / panels) — 1 แถวต่อ 1 ผู้ใช้ต่อ 1 key

| คอลัมน์ | ชนิด | Null | Default | Key / Index | คำอธิบาย |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | N | auto | PK | |
| user_id | BIGINT UNSIGNED | N | | FK → tb_user.id (cascade), UNIQUE(user_id, key) | เจ้าของค่า |
| key | VARCHAR(100) | N | | UNIQUE(user_id, key) | `sidebar`, `panels` |
| value | JSON | N | | | ตาม key |
| created_at / updated_at | TIMESTAMP | Y | | | |

## ตารางโดเมนหลัก (สรุป)
| ตาราง | หน้าที่ |
|---|---|
| `tb_user` | ผู้ใช้ / พนักงาน (auth) |
| `tb_hospital` | โรงพยาบาล |
| `tb_factory` | โรงกำจัด |
| `tb_transaction` | รายการเก็บขน |
| `tb_transaction_dtl` | รายละเอียดถัง/น้ำหนัก |
| `corporate_*` | เว็บองค์กร / CMS |
