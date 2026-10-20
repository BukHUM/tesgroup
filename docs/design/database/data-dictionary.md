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
| `tb_factory` | โรงกำจัด / ศูนย์พัก (`can_receive_transfer`, `can_dispose`) |
| `tb_car` | รถ (`vehicle_kind`: pickup / truck_4w / truck_6w / head_10w=สิบล้อ / head=หัวพ่วง / trailer=ตัวพ่วง / truck=รถทั่วไป — ดู `App\Enums\VehicleKind`) |
| `tb_transaction` | รายการเก็บขน (`delivery_mode`, `transfer_factory_id`, `hub_received_at`) |
| `tb_transaction_dtl` | รายละเอียดถัง/น้ำหนัก |
| `tb_transfer_load` | ถ่ายขึ้นทบ. (น้ำหนักไปทะเบียนรับของ) |
| `tb_transfer_shipment` | เที่ยวส่งต่อ (`trip_label`, Manifest/NON หัว·พ่วง) |
| `tb_transfer_shipment_item` | ผูก load ↔ shipment |
| `corporate_*` | เว็บองค์กร / CMS |

## Transfer hub (ต.ค. 2026)
- `delivery_mode=via_transfer` → จบขาเก็บที่ศูนย์ด้วย `hub_received_at` (ไม่ตั้ง `completed_at`)
- `completed_at` ตั้งเมื่อปิดเที่ยวส่งต่อที่โรงกำจัดปลายทาง (ชั่ง NON)
- Σ `tb_transfer_load.weight_kg` ต่อ TX ≤ Manifest จาก `tb_transaction_dtl`
