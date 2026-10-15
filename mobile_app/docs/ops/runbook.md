# Runbook

| อาการ | ตรวจอะไร | แก้อย่างไร |
|---|---|---|
| crash พุ่งหลังปล่อยเวอร์ชันใหม่ | crash report (symbolicate ด้วย `build/symbols`) | หยุด staged rollout, hotfix, ออก build ใหม่ |
| ผู้ใช้ถูก logout บ่อย (401) | log `session.expired`, อายุ token ฝั่งเซิร์ฟเวอร์ | ปรับอายุ token / ตรวจเวลาเครื่อง |
| หน้ารายการช้า | `RequestMonitor`/`QueryMonitor` ใน build profile, EXPLAIN QUERY PLAN | เพิ่ม index, ลด request ซ้ำ |
| migration ล้มเหลวหลังอัปเดต | log การเปิดฐานข้อมูล, เทสต์ใน `test/drift/` | ออก hotfix พร้อมขั้น migration แก้ ห้ามแก้ขั้นเดิม |
