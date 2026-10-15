# API ที่แอปเรียกใช้ (v1)

Base: `AppConfig.apiBaseUri()` + `/api/v1/` · header: `Accept: application/json`, `Accept-Language: th`, `Authorization: Bearer <token>`
รูปแบบ: `.ai/rules/40-networking.md` (`data` / `meta` / `links`, error `{message, errors}`, วันที่ ISO 8601 `+07:00`, เงินเป็นสตริงทศนิยม)
ถ้า backend มี OpenAPI ของตัวเอง ให้ลิงก์ไปที่ไฟล์นั้นแทนการคัดลอก

| Method | Path | ใช้ที่ | params | ฟิลด์ที่ใช้ | error ที่รองรับ |
|---|---|---|---|---|---|
| GET | `me` | หลัง login | — | `public_id, name, email, abilities[]` | 401 |
| DELETE | `auth/token` | ออกจากระบบ | — | — | 401 (ไม่สนใจ) |
| GET | `me/preferences` | เริ่ม session (ถ้ามี backend) | — | `data.sidebar`, `data.panels` | 401 |
| PATCH | `me/preferences/{name}` | บันทึกสถานะเมนู/panel | `{ "value": ... }` | — | 401, 422 |

> 3 endpoint สุดท้ายเป็นสัญญากับ backend kit — เมื่อสร้าง `flutter + laravel api` ต้องเพิ่มฝั่ง Laravel ให้ตรงกัน
