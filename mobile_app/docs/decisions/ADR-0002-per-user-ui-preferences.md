# ADR-0002: เก็บสถานะเมนูและ panel ต่อผู้ใช้

- สถานะ: ยอมรับ · วันที่: 14 ต.ค. 2569

## บริบท
ต้องจำกลุ่มเมนูที่เปิด, โหมดแถบไอคอน และ panel ที่ขยาย แยกตามผู้ใช้ และคืนค่าเมื่อ login ใหม่ (AGENTS.md กฎข้อ 14, 15)

## การตัดสินใจ
- มี backend → `RemotePreferenceStore` (`GET me/preferences`, `PATCH me/preferences/{name}`) ตามผู้ใช้ไปทุกเครื่อง
- ไม่มี backend → `LocalPreferenceStore` ตาราง `{{TABLE_PREFIX}}user_preferences` (unique `user_id, name`)
- ไม่ใช้ `shared_preferences` เพราะไม่ผูกกับผู้ใช้และไม่มีสคีมา
- โหลดครั้งเดียวต่อ session, บันทึกแบบ debounce 500 ms, key ตรวจกับ whitelist (`NavConfig.groupKeys`, รูปแบบ `screen.tab.panel`)
- ไม่ลบตอน logout (ไม่มีข้อมูลส่วนบุคคล) — ข้อยกเว้นที่บันทึกไว้ของกฎ M9

## ผลที่ตามมา
backend kit ต้องมี endpoint 2 ตัวข้างบน (บันทึกใน `docs/design/api/api-v1.md`)
