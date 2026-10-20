# ERD

Prefix ตารางธุรกิจ: `tb_` (โดเมนหลัก) และ `corporate_` (CMS) — ดู [ADR-0001](../../decisions/ADR-0001-table-prefixes.md)

เอกสารนี้ยังไม่ใช่ ERD ครบทุกตารางของ WTMS (มี 60+ ตาราง) — แหล่งความจริงของ schema คือ migrations ใน `database/migrations/` และ baseline ใน [`DATABASE_SCHEMA_AUDIT_BASELINE.md`](DATABASE_SCHEMA_AUDIT_BASELINE.md)

อัปเดตเมื่อเพิ่มตาราง/FK สำคัญ

```mermaid
erDiagram
    tb_user ||--o{ tb_user_preferences : has
    tb_hospital ||--o{ tb_transaction : receives
    tb_factory ||--o{ tb_transaction : disposes
    tb_transaction ||--o{ tb_transaction_dtl : lines
    tb_user ||--o{ tb_transaction : drives

    tb_user {
        bigint id PK
        varchar uname
        varchar user_code
        varchar email
        tinyint inactive
    }
    tb_user_preferences {
        bigint id PK
        bigint user_id FK
        varchar key
        json value
    }
    tb_transaction {
        bigint id PK
        bigint hospital_id FK
        bigint factory_id FK
        varchar delivery_mode
        bigint transfer_factory_id FK
        timestamp hub_received_at
        date doc_date
        varchar tankcar
    }

    tb_transaction ||--o{ tb_transfer_load : allocates
    tb_car ||--o{ tb_transfer_load : receives
    tb_transfer_load }o--o| tb_transfer_shipment : included_in
    tb_transfer_shipment ||--o{ tb_transfer_shipment_item : has
    tb_factory ||--o{ tb_transfer_shipment : hub
    tb_factory ||--o{ tb_transfer_shipment : destination

    tb_transfer_load {
        bigint id PK
        bigint transaction_id FK
        bigint loaded_onto_car_id FK
        decimal weight_kg
        bigint transfer_shipment_id FK
    }
    tb_transfer_shipment {
        bigint id PK
        varchar trip_label
        date shipment_date
        bigint head_car_id FK
        bigint trailer_car_id FK
        decimal manifest_total_kg
        decimal non_total_kg
        varchar status
    }
```
