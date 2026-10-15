# Data dictionary — ฐานข้อมูลในเครื่อง

กติกา: `.ai/rules/20-data.md` · schemaVersion ปัจจุบัน: 1

## `{{TABLE_PREFIX}}user_preferences`
ค่าตั้งหน้าจอต่อผู้ใช้ (สถานะเมนู, panel) — ใช้เมื่อไม่มี backend หรือเป็นสำเนาในเครื่อง ไม่มีข้อมูลส่วนบุคคล จึงไม่ลบตอน logout เพื่อคืนสถานะเดิมเมื่อ login ใหม่

| คอลัมน์ | ชนิด | NULL | คีย์/ดัชนี | ความหมาย |
|---|---|---|---|---|
| `id` | INTEGER | ไม่ | PK | รหัสในเครื่อง ไม่ส่งไปเซิร์ฟเวอร์ |
| `user_id` | TEXT(1–64) | ไม่ | UNIQUE(user_id, name) | public id ของผู้ใช้ที่ login |
| `name` | TEXT(1–50) | ไม่ | UNIQUE(user_id, name) | `sidebar` = `{"expanded": [...], "collapsed": bool}`, `panels` = `["settings.integrations.line", ...]` |
| `value` | TEXT | ไม่ | | JSON |
| `updated_at` | TEXT (ISO 8601 UTC) | ไม่ | | เวลาบันทึกล่าสุด |
