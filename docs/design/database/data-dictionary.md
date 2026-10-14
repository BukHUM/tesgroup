# Data dictionary

## `{{TABLE_PREFIX}}<table>`
คำอธิบาย: 

| คอลัมน์ | ชนิด | Null | Default | Key / Index | คำอธิบาย |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | N | auto | PK | |
| public_id | CHAR(26) | N | | UNIQUE | ULID ใช้ใน URL/API |
| created_at / updated_at | TIMESTAMP | Y | | | |

Index:
| ชื่อ | คอลัมน์ | ใช้กับ query |
|---|---|---|

## `{{TABLE_PREFIX}}user_preferences`
คำอธิบาย: ค่าการแสดงผลของผู้ใช้แต่ละคน (เช่น สถานะ sidebar) — 1 แถวต่อ 1 ผู้ใช้ต่อ 1 key

| คอลัมน์ | ชนิด | Null | Default | Key / Index | คำอธิบาย |
|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | N | auto | PK | |
| user_id | BIGINT UNSIGNED | N | | FK → users.id (cascade), UNIQUE(user_id, key) | เจ้าของค่า |
| key | VARCHAR(100) | N | | UNIQUE(user_id, key) | `sidebar` = สถานะเมนู, `panels` = รายการ panel ที่ขยาย |
| value | JSON | N | | | `sidebar`: `{"expanded":["sales"],"collapsed":false}` · `panels`: `["settings.integrations.line"]` (สูงสุด 200) |
| created_at / updated_at | TIMESTAMP | Y | | | |

Index: `unique(user_id, key)` ใช้ทั้งป้องกันซ้ำ และ query โหลดค่าของผู้ใช้ (1 query ต่อ request)
