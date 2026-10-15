# ERD — ฐานข้อมูลในเครื่อง (drift / SQLite)

อัปเดตทุกครั้งที่เปลี่ยน schema (`schemaVersion`) — ตารางทุกตัวขึ้นต้นด้วย `{{TABLE_PREFIX}}`

```mermaid
erDiagram
    USER_PREFERENCES {
        INTEGER id PK
        TEXT user_id "public id (ULID) ของผู้ใช้"
        TEXT name "sidebar | panels"
        TEXT value "JSON"
        TEXT updated_at "ISO 8601 UTC"
    }
```

> ชื่อจริงของตาราง: `{{TABLE_PREFIX}}user_preferences` (unique: `user_id, name`)
