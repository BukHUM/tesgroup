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
        date doc_date
        varchar tankcar
    }
```
